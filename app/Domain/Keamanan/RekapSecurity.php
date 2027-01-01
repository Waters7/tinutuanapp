<?php

namespace App\Domain\Keamanan;

use App\Domain\Master\PosJaga;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** Laporan security mingguan dan bulanan untuk kepala keamanan. Minggu dihitung dari Senin sampai Minggu. */
class RekapSecurity
{
    public function index(Request $request): View
    {
        return view('layanan.rekap-security', $this->data($request));
    }

    public function pdf(Request $request): Response
    {
        $data = $this->data($request);
        audit('data.unduh', ['modul' => 'rekap-security', 'jumlah' => $data['laporan']->count()]);

        return Pdf::loadView('layanan.cetak-rekap-security', $data)->setPaper('a4')
            ->stream('laporan-security-'.$data['periode'].'-'.$data['awal']->toDateString().'.pdf')->header('Cache-Control', 'private, no-store');
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $input = $request->validate(['periode' => 'nullable|in:minggu,bulan', 'tanggal' => 'nullable|date_format:Y-m-d|after_or_equal:2020-01-01|before_or_equal:2100-12-31']);
        $periode = $input['periode'] ?? 'minggu';
        $kini = CarbonImmutable::now('Asia/Makassar')->locale('id');
        $hari = isset($input['tanggal']) ? CarbonImmutable::createFromFormat('!Y-m-d', $input['tanggal'], 'Asia/Makassar')->locale('id') : $kini;
        $bulanan = $periode === 'bulan';
        $awal = $bulanan ? $hari->startOfMonth() : $hari->startOfWeek(CarbonImmutable::MONDAY);
        $berikut = $bulanan ? $awal->addMonth() : $awal->addWeek();
        $sebelum = $bulanan ? $awal->subMonth() : $awal->subWeek();
        $akhir = $berikut->subDay();
        $laporan = $this->rentang($awal, $berikut)->with(['pos:id,nama', 'tindakan', 'berita:id,laporan_kejadian_id,nomor'])->orderBy('waktu_kejadian')->orderBy('id')->get();

        return [
            'periode' => $periode, 'awal' => $awal, 'akhir' => $akhir, 'kini' => $kini, 'sebelum' => $sebelum,
            'berikut' => $berikut->lte($kini) ? $berikut : null,
            'judul' => $bulanan ? $awal->translatedFormat('F Y') : $awal->translatedFormat($awal->isSameYear($akhir) ? 'j F' : 'j F Y').' sampai '.$akhir->translatedFormat('j F Y'),
            'laporan' => $laporan, 'jumlahLalu' => $this->rentang($sebelum, $awal)->count(),
            'tingkat' => $laporan->countBy('tingkat'), 'kategori' => $laporan->countBy('kategori'),
            'belumSelesai' => $laporan->where('status', '!=', StatusLaporan::Selesai->value)->count(),
            'perPos' => $this->perPos($laporan),
        ];
    }

    private function rentang(CarbonImmutable $dari, CarbonImmutable $sampai): Builder
    {
        return Laporan::where('waktu_kejadian', '>=', $dari->utc())->where('waktu_kejadian', '<', $sampai->utc());
    }

    /**
     * Pos aktif tetap tampil walaupun tidak mengirim laporan, supaya pos yang diam terlihat.
     *
     * @param  Collection<int, Laporan>  $laporan
     * @return Collection<int, array{nama: string, jumlah: int, berat: int, jaga_malam: int, tamu: int, belum: int}>
     */
    private function perPos(Collection $laporan): Collection
    {
        $menurutPos = $laporan->groupBy('pos_jaga_id');

        return PosJaga::where('aktif', true)->orWhereIn('id', $menurutPos->keys())->orderBy('id')->get(['id', 'nama'])
            ->map(function (PosJaga $pos) use ($menurutPos): array {
                $isi = $menurutPos->get($pos->id, collect());

                return [
                    'nama' => $pos->nama, 'jumlah' => $isi->count(), 'berat' => $isi->where('tingkat', 'berat')->count(),
                    'jaga_malam' => $isi->where('kategori', 'jaga_malam')->count(), 'tamu' => $isi->sum(fn (Laporan $l): int => count($l->tamu ?? [])),
                    'belum' => $isi->where('status', '!=', StatusLaporan::Selesai->value)->count(),
                ];
            })->toBase();
    }
}
