<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\FormLayanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaJadwal
{
    public function index(Request $request): View
    {
        [$pos, $bulan, $semuaPos] = $this->pilihan($request);
        $daftar = JadwalJaga::daftar($pos->id, $bulan->format('Y-m'));
        $versi = $this->versi($daftar);
        $bisaUbah = $request->user()->can('kelola keamanan');
        $lama = null;
        if ($bisaUbah && is_array(old('baris'))) {
            $daftar = collect(old('baris'))->filter(fn (mixed $baris): bool => is_array($baris))
                ->map(fn (array $baris): JadwalJaga => new JadwalJaga(['nama' => (string) ($baris['nama'] ?? ''), 'pola' => (string) ($baris['pola'] ?? '')]))->values();
        } elseif ($bisaUbah && $daftar->isEmpty()) {
            $lama = JadwalJaga::where('pos_jaga_id', $pos->id)->where('bulan', '<', $bulan->format('Y-m'))->max('bulan');
            $daftar = ($lama ? JadwalJaga::daftar($pos->id, $lama)->pluck('nama') : collect())->merge(PetugasJaga::namaDi($pos->id))
                ->unique(fn (string $nama): string => mb_strtolower($nama))->take(JadwalJaga::BATAS)->values()
                ->map(fn (string $nama): JadwalJaga => new JadwalJaga(['nama' => $nama, 'pola' => '']));
        }
        $sekarang = now('Asia/Makassar')->toImmutable();

        return view('layanan.jadwal-jaga', [
            'pos' => $pos, 'bulan' => $bulan, 'semuaPos' => $semuaPos, 'daftar' => $daftar, 'versi' => $versi, 'bisaUbah' => $bisaUbah,
            'namaDari' => $lama ? CarbonImmutable::createFromFormat('!Y-m', $lama) : null, 'belumDisimpan' => $bisaUbah && is_array(old('baris')),
            'shift' => ShiftJaga::semua(), 'sekarang' => $sekarang,
            'petugas' => $bisaUbah ? PetugasJaga::namaDi($pos->id) : collect(),
            'berlangsung' => ShiftJaga::berlangsung($sekarang), 'bertugas' => JadwalJaga::bertugas($sekarang),
        ]);
    }

    public function simpan(FormLayanan $request): RedirectResponse
    {
        [$pos, $bulan] = $this->pilihan($request);
        $kunci = $bulan->format('Y-m');
        $baris = collect($request->validated('baris', []))->values();
        if ($baris->contains(fn (array $satu): bool => strlen($satu['pola']) !== $bulan->daysInMonth)) {
            throw ValidationException::withMessages(['baris' => 'Jumlah tanggal tidak sesuai dengan bulan ini. Muat ulang halaman, lalu isi kembali.']);
        }
        DB::transaction(function () use ($request, $pos, $kunci, $baris): void {
            DB::table('pos_jaga')->orderBy('id')->lockForUpdate()->get('id');
            if ($request->versi !== $this->versi(JadwalJaga::daftar($pos->id, $kunci))) {
                throw ValidationException::withMessages(['versi' => 'Jadwal ini baru saja diubah pengguna lain. Simpan lagi untuk memakai isian Anda, atau muat ulang halaman untuk melihat perubahannya.']);
            }
            $this->tolakBentrok($pos->id, $kunci, $baris);
            JadwalJaga::where('pos_jaga_id', $pos->id)->where('bulan', $kunci)->delete();
            foreach ($baris as $urutan => $satu) {
                JadwalJaga::create($satu + ['pos_jaga_id' => $pos->id, 'bulan' => $kunci, 'urutan' => $urutan]);
            }
            audit('jadwal_jaga.simpan', ['id' => $pos->id, 'bulan' => $kunci, 'jumlah' => $baris->count()]);
        });

        return redirect()->route('jaga.index', ['pos' => $pos->id, 'bulan' => $kunci])->with('success', 'Jadwal jaga '.$pos->nama.' bulan '.$bulan->locale('id')->translatedFormat('F Y').' tersimpan.');
    }

    /** Hasil baca ditampilkan dulu di tabel dan baru berlaku setelah disimpan. */
    public function impor(FormLayanan $request): RedirectResponse
    {
        [$pos, $bulan] = $this->pilihan($request);
        $baris = LembarJaga::baca($request->file('file'), $pos->nama, $bulan);

        return redirect()->route('jaga.index', ['pos' => $pos->id, 'bulan' => $bulan->format('Y-m')])
            ->withInput(compact('baris'))->with('pesan', count($baris).' petugas terbaca dari Excel. Periksa tabelnya, lalu pilih Simpan jadwal.');
    }

    public function shift(FormLayanan $request): RedirectResponse
    {
        $semua = collect($request->validated('shift'))->map(fn (array $satu): array => ['aktif' => (bool) ($satu['aktif'] ?? false), 'mulai' => $satu['mulai'], 'selesai' => $satu['selesai']]);
        if (! $semua->contains('aktif', true)) {
            throw ValidationException::withMessages(['shift' => 'Pilih setidaknya satu shift yang dipakai.']);
        }
        ShiftJaga::simpan($semua->all());
        audit('shift_jaga.simpan');

        return back()->with('success', 'Jam shift tersimpan.');
    }

    public function excel(Request $request): StreamedResponse
    {
        [$pos, $bulan] = $this->pilihan($request);
        $daftar = JadwalJaga::daftar($pos->id, $bulan->format('Y-m'));
        audit('data.unduh', ['modul' => 'jadwal-jaga', 'jumlah' => $daftar->count()]);

        return LembarJaga::unduh($pos->nama, $bulan, $daftar);
    }

    public function pdf(Request $request): Response
    {
        [$pos, $bulan] = $this->pilihan($request);

        return Pdf::loadView('layanan.cetak-jadwal-jaga', [
            'pos' => $pos, 'bulan' => $bulan, 'daftar' => JadwalJaga::daftar($pos->id, $bulan->format('Y-m')), 'shift' => ShiftJaga::aktif(),
        ])->setPaper('a4', 'landscape')->stream('jadwal-jaga-'.str($pos->nama)->slug().'-'.$bulan->format('Y-m').'.pdf')->header('Cache-Control', 'private, no-store');
    }

    /** @return array{object, CarbonImmutable, Collection<int, object>} */
    private function pilihan(Request $request): array
    {
        $data = $request->validate(['pos' => 'nullable|integer', 'bulan' => 'nullable|date_format:Y-m|after_or_equal:2020-01|before_or_equal:2100-12']);
        $semua = DB::table('pos_jaga')->where('aktif', true)->orderBy('id')->get(['id', 'nama']);
        $pos = isset($data['pos']) ? $semua->firstWhere('id', (int) $data['pos'])
            : ($semua->firstWhere('id', PetugasJaga::where('user_id', $request->user()->id)->value('pos_jaga_id')) ?? $semua->first());
        abort_unless($pos, 404, 'Pos jaga tidak ditemukan.');

        return [$pos, CarbonImmutable::createFromFormat('!Y-m', $data['bulan'] ?? now('Asia/Makassar')->format('Y-m')), $semua];
    }

    private function versi(Collection $daftar): string
    {
        return hash('sha256', $daftar->map(fn (JadwalJaga $baris): string => $baris->nama.'|'.$baris->pola)->implode("\n"));
    }

    /** Satu orang tidak dapat berjaga di dua kampus pada tanggal yang sama. */
    private function tolakBentrok(int $pos, string $bulan, Collection $baris): void
    {
        $lain = JadwalJaga::where('bulan', $bulan)->where('pos_jaga_id', '!=', $pos)->get()->groupBy(fn (JadwalJaga $satu): string => mb_strtolower($satu->nama));
        $namaPos = DB::table('pos_jaga')->pluck('nama', 'id');
        foreach ($baris as $satu) {
            foreach ($lain->get(mb_strtolower($satu['nama']), []) as $jadwal) {
                foreach (str_split($satu['pola']) as $i => $kode) {
                    if (str_contains('PSM', $kode) && str_contains('PSM', $jadwal->kode($i + 1))) {
                        throw ValidationException::withMessages(['baris' => $satu['nama'].' sudah dijadwalkan di '.$namaPos[$jadwal->pos_jaga_id].' pada tanggal '.($i + 1).'. Ubah salah satunya, atau bedakan namanya bila orangnya berbeda.']);
                    }
                }
            }
        }
    }
}
