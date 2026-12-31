<?php

namespace App\Domain\Laporan;

use App\Domain\Kunjungan\Ekspor;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Kunjungan\Survei;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardEksekutif
{
    public function __invoke(Request $request): View|BinaryFileResponse
    {
        $filter = $request->validate([
            'periode' => 'nullable|in:harian,bulanan,tahunan', 'tanggal' => 'nullable|date_format:Y-m-d', 'format' => 'nullable|in:xlsx',
        ]);
        $periode = $filter['periode'] ?? 'bulanan';
        $tanggal = $filter['tanggal'] ?? Layanan::hari();
        [$awal, $akhir] = RekapLayanan::rentang($periode, CarbonImmutable::parse($tanggal, 'Asia/Makassar'));
        $awalLalu = match ($periode) {
            'tahunan' => $awal->subYear(), 'bulanan' => $awal->subMonth(), default => $awal->subDay(),
        };
        // Periode yang masih berjalan dibandingkan dengan bagian yang sama dari periode sebelumnya.
        $kini = CarbonImmutable::now('Asia/Makassar');
        $berjalan = $kini->betweenIncluded($awal, $akhir);
        $akhirLalu = $awal->subSecond();
        if ($berjalan) {
            $akhirLalu = $akhirLalu->min($awalLalu->addSeconds((int) $awal->diffInSeconds($kini)));
        }
        $ringkas = $request->user()->hanyaAgregat();
        $data = (new RingkasanEksekutif($ringkas))->hitung($awal, $akhir, $periode, $awalLalu, $akhirLalu) + [
            'periode' => $periode, 'tanggal' => $tanggal, 'ringkas' => $ringkas, 'berjalan' => $berjalan,
            'judul' => $awal->translatedFormat(match ($periode) {
                'tahunan' => 'Y', 'bulanan' => 'F Y', default => 'l, j F Y'
            }),
            'pembanding' => match ($periode) {
                'tahunan' => 'tahun '.$awalLalu->year, 'bulanan' => $awalLalu->translatedFormat('F Y'), default => $awalLalu->translatedFormat('j F'),
            }.($berjalan ? ' pada rentang yang sama' : ''),
            'sebelum' => $awal->subDay()->toDateString(),
            'sesudah' => $akhir < $kini ? $akhir->addSecond()->toDateString() : null,
        ];

        return isset($filter['format']) ? $this->unduh($data) : view('laporan-eksekutif', $data);
    }

    /** @param array<string, mixed> $data */
    private function unduh(array $data): BinaryFileResponse
    {
        $angka = fn (?int $nilai): int|string => $nilai ?? 'disembunyikan';
        $baris = [
            ['Dashboard eksekutif', $data['judul']],
            [],
            ['Kunjungan per layanan', 'Antrian online', 'Datang langsung', 'Jumlah', 'Tunggu (mnt)', 'Layanan (mnt)'],
            ...array_map(fn (array $b): array => [$b['nama'], $angka($b['online']), $angka($b['onsite']), $angka($b['total']), $b['tunggu'], $b['lama']], $data['loket']),
            ['Semua kunjungan', $angka($data['jumlah']['online']), $angka($data['jumlah']['onsite']), $angka($data['jumlah']['total']), $data['tunggu'], ''],
            [],
            ['Survei layanan', 'Rata-rata (1 sampai 5)'],
            ...array_map(fn (string $kolom, string $nama): array => [$nama, $data['aspek'][$kolom] ?? 'belum ada'], array_keys(Survei::ASPEK), Survei::ASPEK),
            ['Banyaknya penilaian', $data['penilaian'] ?? ($data['ringkas'] ? 'disembunyikan' : 0)],
            [],
            ['Kunjungan per waktu', 'Antrian online', 'Datang langsung', 'Jumlah'],
            ...array_map(fn (array $b): array => [$b['lengkap'], $angka($b['online']), $angka($b['onsite']), $angka($b['total'])], $data['grafik']),
            [],
            ['Layanan', 'Masuk', 'Selesai', 'Berjalan', 'Ditolak atau batal', 'Sebelumnya', 'Acuan tanggal'],
            ...array_map(fn (array $b): array => [$b['nama'], $angka($b['masuk']), $angka($b['selesai']), $angka($b['berjalan']), $angka($b['batal']), $angka($b['lalu']), $b['acuan']], $data['modul']),
        ];
        audit('data.unduh', ['modul' => 'eksekutif', 'jumlah' => count($baris)]);

        return Excel::download(new Ekspor($baris), 'eksekutif-'.$data['periode'].'-'.$data['tanggal'].'.xlsx');
    }
}
