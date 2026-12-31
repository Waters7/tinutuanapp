<?php

namespace App\Domain\Keamanan;

use App\Domain\Laporan\UnduhData;
use App\Domain\Layanan\FormLayanan;
use App\Domain\Master\Notifikasi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaLaporan
{
    /** Petugas yang sudah masuk tidak memerlukan PIN. Posnya diambil dari QR yang dipindai atau dari daftar petugas. */
    private function pos()
    {
        $akun = $this->petugas();
        if ($akun && $pos = PetugasJaga::posSekarang($akun)) {
            return $pos;
        }
        $pos = DB::table('pos_jaga')->where('aktif', true)->find(session('jaga.id'));

        return $pos && session('jaga.sampai') > time() && session('jaga.tanda') === hash('sha256', (string) $pos->pin_hash) ? $pos : null;
    }

    private function petugas(): ?User
    {
        return auth()->user()?->petugasKeamanan() ? auth()->user() : null;
    }

    public function form()
    {
        $pos = $this->pos();
        $akun = $pos ? $this->petugas() : null;
        $daftar = $pos ? JadwalJaga::bertugas(CarbonImmutable::now())->get($pos->id, collect()) : DB::table('pos_jaga')->where('aktif', true)->pluck('nama', 'id');
        $petugas = $pos && $daftar->isEmpty() ? PetugasJaga::namaDi($pos->id) : collect();

        return view('layanan.lapor', compact('pos', 'daftar', 'petugas', 'akun'));
    }

    public function pin(FormLayanan $request)
    {
        $pos = DB::table('pos_jaga')->where('aktif', true)->find($request->pos_jaga_id);
        if ($pos && ! $pos->pin_hash) {
            throw ValidationException::withMessages(['pin' => 'PIN '.$pos->nama.' belum diisi. Minta super admin mengisinya di Pengaturan, bagian Pos jaga.']);
        }
        if (! $pos || ! Hash::check((string) $request->pin, $pos->pin_hash)) {
            throw ValidationException::withMessages(['pin' => 'Pos atau PIN salah.']);
        }
        session()->regenerate();
        session(['jaga' => ['id' => $pos->id, 'sampai' => time() + 1800, 'tanda' => hash('sha256', $pos->pin_hash)]]);

        return redirect('/lapor');
    }

    public function keluar(Request $request)
    {
        $request->session()->forget('jaga');

        return redirect('/lapor');
    }

    public function baru(FormLayanan $request)
    {
        $pos = $this->pos();
        abort_unless($pos, 403, 'Masukkan PIN pos kembali.');
        $ip = hash_hmac('sha256', $request->ip().'|'.$request->userAgent(), config('app.key'));
        foreach (['jaga-pos-'.$pos->id, 'jaga-alat-'.$ip] as $kunci) {
            abort_if(RateLimiter::hit($kunci, 3600) > 10, 429, 'Batas sepuluh laporan per jam telah tercapai.');
        }
        $data = $request->safe()->except('foto');
        $akun = $this->petugas();
        if ($akun) {
            $data['nama_petugas'] = $akun->name;
        }
        if (isset($data['tamu'])) {
            $data['tamu'] = array_map(fn (array $t): array => ['identitas' => (bool) $t['identitas']] + $t, array_values($data['tamu']));
        }
        $data['waktu_kejadian'] = Carbon::parse($data['waktu_kejadian'], 'Asia/Makassar')->utc();
        DB::transaction(function () use ($data, $pos, $ip, $request) {
            $item = Laporan::create($data + ['pos_jaga_id' => $pos->id, 'ip_hash' => $ip]);
            foreach ($request->file('foto', []) as $file) {
                $item->foto()->create(['path' => unggah($file, 'keamanan')]);
            }
            if ($item->tingkat === 'berat') {
                $this->buatBerita($item);
                foreach (User::role('kepala_keamanan')->where('aktif', true)->get() as $kepala) {
                    $catatan = Notifikasi::create([
                        'kanal' => 'email', 'tujuan' => $kepala->email, 'status' => 'menunggu',
                        'isi' => 'Laporan berat #'.$item->id.' memerlukan tindak lanjut di panel keamanan.',
                        'terkait_type' => Laporan::class, 'terkait_id' => $item->id,
                    ]);
                    $kepala->notify(new PeringatanKejadian($catatan));
                }
            }
        });
        session()->forget('jaga');

        return $akun ? to_route('panel')->with('success', 'Laporan terkirim ke kepala keamanan.') : redirect('/lapor')->with('terkirim', true);
    }

    public function index(Request $request): View|BinaryFileResponse
    {
        $request->validate(['q' => 'nullable|string|max:100', 'kategori' => ['nullable', Rule::in(array_keys(Laporan::KATEGORI))], 'pos' => 'nullable|integer',
            'mulai' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:mulai']);
        $status = $request->enum('status', StatusLaporan::class);
        $berat = $request->boolean('berat');
        $jumlahBerat = Laporan::where('tingkat', 'berat')->where('status', StatusLaporan::Baru)->count();
        $daftar = Laporan::with(['pos:id,nama', 'foto', 'tindakan.petugas:id,name', 'berita'])
            ->when($request->filled('laporan'), fn ($query) => $query->whereKey($request->integer('laporan')))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($berat, fn ($query) => $query->where('tingkat', 'berat'))
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->input('kategori')))
            ->when($request->filled('pos'), fn ($query) => $query->where('pos_jaga_id', $request->integer('pos')))
            ->when($request->filled('mulai'), fn ($query) => $query->where('waktu_kejadian', '>=', CarbonImmutable::parse($request->input('mulai'), 'Asia/Makassar')->utc()))
            ->when($request->filled('sampai'), fn ($query) => $query->where('waktu_kejadian', '<', CarbonImmutable::parse($request->input('sampai'), 'Asia/Makassar')->addDay()->utc()))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $cari = '%'.$request->input('q').'%';
                $query->where(fn (Builder $q) => $q->whereLike('lokasi', $cari)->orWhereLike('kronologi', $cari)->orWhereLike('nama_petugas', $cari));
            })->latest('id');
        if ($request->query('format') === 'xlsx') {
            return UnduhData::xlsx('laporan-kejadian', ['ID', 'Waktu kejadian (WITA)', 'Pos', 'Petugas', 'Kategori', 'Tingkat', 'Lokasi', 'Kronologi', 'Pihak terlibat', 'Tamu eksternal', 'Status', 'Tindak lanjut', 'Berita acara'],
                $daftar->limit(UnduhData::BATAS + 1)->get(), fn (Laporan $l): array => [
                    $l->id, UnduhData::waktu($l->waktu_kejadian), $l->pos->nama, $l->nama_petugas, UnduhData::label($l->kategori), UnduhData::label($l->tingkat),
                    $l->lokasi, $l->kronologi, $l->pihak_terlibat, $l->ringkasanTamu(), UnduhData::label($l->status), $l->tindakan->pluck('catatan')->implode("\n"), $l->berita?->nomor,
                ]);
        }
        $daftar = $daftar->paginate(20)->withQueryString();
        $pos = DB::table('pos_jaga')->orderBy('nama')->pluck('nama', 'id');

        return view('layanan.keamanan', compact('pos', 'daftar', 'status', 'berat', 'jumlahBerat'));
    }

    private function buatBerita(Laporan $item): void
    {
        $item->berita()->create(['nomor' => nomor('berita_acara'), 'isi' => $item->kronologi."\n\nPihak terlibat — ".($item->pihak_terlibat ?: 'Belum dicatat').($item->ringkasanTamu() ? "\nTamu eksternal — ".$item->ringkasanTamu() : '')."\nSaksi — ................\nBarang bukti — foto terlampir"]);
        $this->simpanDraf($item->fresh());
    }

    /** Kejadian ringan atau sedang juga dapat memerlukan berita acara. */
    public function berita(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $item = Laporan::lockForUpdate()->findOrFail($id);
            abort_if($item->berita()->exists(), 409, 'Berita acara sudah dibuat.');
            $this->buatBerita($item);
        });

        return back()->with('success', 'Draf berita acara dibuat.');
    }

    private function simpanDraf(Laporan $item): string
    {
        $pos = $item->pos;
        $pdf = Pdf::loadView('layanan.berita', compact('pos', 'item'))->output();
        $path = $item->berita->file_pdf_path ?? 'keamanan/'.Str::uuid().'.pdf';
        throw_unless(Storage::disk('local')->put($path, $pdf), RuntimeException::class, 'Berita acara gagal disimpan.');
        $item->berita->update(['file_pdf_path' => $path]);

        return $pdf;
    }

    public function tindak(FormLayanan $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $item = Laporan::lockForUpdate()->findOrFail($id);
            abort_unless($request->status === $item->status, 409);
            $item->tindakan()->create(['oleh' => auth()->id(), 'catatan' => $request->catatan]);
            if (! ($request->boolean('catat') && $item->status === StatusLaporan::Ditindaklanjuti->value)) {
                $item->update(['status' => StatusLaporan::from($item->status)->berikutnya()->value]);
            }
            if ($item->berita) {
                $this->simpanDraf($item);
            }
        });

        return back()->with('success', 'Tindak lanjut tercatat.');
    }

    public function pdf(Laporan $item): StreamedResponse
    {
        $path = $item->berita()->firstOrFail()->file_pdf_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, 'berita-acara-'.$item->id.'.pdf', [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function draf(FormLayanan $request, Laporan $item): Response
    {
        $pdf = DB::transaction(function () use ($request, $item): string {
            $laporan = Laporan::lockForUpdate()->findOrFail($item->id);
            $laporan->berita()->firstOrFail()->update($request->validated());

            return $this->simpanDraf($laporan);
        });

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename=berita-acara.pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
