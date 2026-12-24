<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\FormLayanan;
use App\Domain\Master\Notifikasi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaLaporan
{
    private function pos()
    {
        $pos = DB::table('pos_jaga')->where('aktif', true)->find(session('jaga.id'));

        return $pos && session('jaga.sampai') > time() && session('jaga.tanda') === hash('sha256', $pos->pin_hash) ? $pos : null;
    }

    public function form()
    {
        $pos = $this->pos();
        $daftar = $pos ? DB::table('pegawai')->where('aktif', true)->where('is_security', true)->orderBy('nama')->pluck('nama', 'id')
            : DB::table('pos_jaga')->where('aktif', true)->pluck('nama', 'id');

        return view('layanan.lapor', compact('pos', 'daftar'));
    }

    public function pin(FormLayanan $request)
    {
        $pos = DB::table('pos_jaga')->where('aktif', true)->find($request->pos_jaga_id);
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
        $data = $request->safe()->except(['petugas_id', 'foto']);
        $data['nama_petugas'] = DB::table('pegawai')->where('id', $request->petugas_id)->value('nama');
        $data['waktu_kejadian'] = Carbon::parse($data['waktu_kejadian'], 'Asia/Makassar')->utc();
        DB::transaction(function () use ($data, $pos, $ip, $request) {
            $item = Laporan::create($data + ['pos_jaga_id' => $pos->id, 'ip_hash' => $ip]);
            foreach ($request->file('foto') as $file) {
                $item->foto()->create(['path' => unggah($file, 'keamanan')]);
            }
            if ($item->tingkat === 'berat') {
                $item->berita()->create(['nomor' => nomor('berita_acara'), 'isi' => $item->kronologi."\n\nPihak terlibat — ".($item->pihak_terlibat ?: 'Belum dicatat')."\nSaksi — ................\nBarang bukti — foto terlampir"]);
                $this->simpanDraf($item->fresh());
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

        return redirect('/lapor')->with('terkirim', true);
    }

    public function index(Request $request): View
    {
        $status = $request->enum('status', StatusLaporan::class);
        $berat = $request->boolean('berat');
        $jumlahBerat = Laporan::where('tingkat', 'berat')->where('status', StatusLaporan::Baru)->count();
        $daftar = Laporan::with(['pos:id,nama', 'foto', 'tindakan.petugas:id,name', 'berita'])
            ->when($request->filled('laporan'), fn ($query) => $query->whereKey($request->integer('laporan')))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($berat, fn ($query) => $query->where('tingkat', 'berat'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('layanan.keamanan', compact('daftar', 'status', 'berat', 'jumlahBerat'));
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
            $item->update(['status' => StatusLaporan::from($item->status)->berikutnya()->value]);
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
