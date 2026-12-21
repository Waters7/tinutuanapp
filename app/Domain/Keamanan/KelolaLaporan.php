<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\FormLayanan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
                    DB::table('notifikasi')->insert(['kanal' => 'email', 'tujuan' => $kepala->email, 'isi' => 'Laporan berat #'.$item->id.' memerlukan tindak lanjut di panel keamanan.', 'status' => 'menunggu', 'terkait_type' => Laporan::class, 'terkait_id' => $item->id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
        session()->forget('jaga');

        return redirect('/lapor')->with('terkirim', true);
    }

    public function index()
    {
        $daftar = Laporan::with(['foto', 'tindakan', 'berita'])->latest('id')->paginate(20);

        return view('layanan.keamanan', compact('daftar'));
    }

    private function simpanDraf(Laporan $item): string
    {
        $pos = DB::table('pos_jaga')->find($item->pos_jaga_id);
        $pdf = Pdf::loadView('layanan.berita', compact('pos', 'item'))->output();
        $path = $item->berita->file_pdf_path ?? 'keamanan/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $pdf);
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

    public function draf(FormLayanan $request, Laporan $item)
    {
        $item->berita()->firstOrFail()->update($request->validated());

        return response($this->simpanDraf($item), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename=berita-acara.pdf']);
    }
}
