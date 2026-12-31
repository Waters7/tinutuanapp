<?php

namespace App\Domain\Laporan;

use App\Domain\Kunjungan\Layanan;
use App\Domain\Kunjungan\Survei;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Angka untuk dashboard eksekutif. Kunjungan online berasal dari booking yang check-in, selebihnya datang langsung.
 *
 * Bila $ringkas, hitungan yang mewakili kurang dari lima orang menjadi null. Rincian online dan onsite ikut
 * disembunyikan agar angkanya tidak dapat dihitung balik dari jumlahnya.
 */
class RingkasanEksekutif
{
    private const SELESAI = [
        'booking' => ['hadir'], 'legalisir' => ['diambil'], 'paket' => ['diambil'], 'tiket' => ['selesai'],
        'peminjaman' => ['dikembalikan'], 'keamanan' => ['selesai'], 'cctv' => ['diserahkan'],
    ];

    private const BATAL = ['ditolak', 'dibatalkan', 'batal'];

    public function __construct(private bool $ringkas = false) {}

    /** @return array<string, mixed> */
    public function hitung(CarbonImmutable $awal, CarbonImmutable $akhir, string $periode, CarbonImmutable $awalLalu, CarbonImmutable $akhirLalu): array
    {
        $kunjungan = $this->kunjungan($awal, $akhir);
        $jumlah = $this->bagi($kunjungan);
        $antrian = DB::table('antrian as a')->join('kunjungan as k', 'k.id', '=', 'a.kunjungan_id')
            ->whereNull('a.deleted_at')->whereNull('k.deleted_at')->whereBetween('k.waktu_masuk', [$awal->utc(), $akhir->utc()])
            ->get(['a.kunjungan_id', 'a.jenis_layanan_id', 'a.created_at', 'a.mulai_layan', 'a.selesai_pada']);
        $nilai = DB::table('survei_kepuasan as s')->whereNull('s.deleted_at')->whereIn('s.kunjungan_id', $this->rentangKunjungan($awal, $akhir)->select('k.id'))
            ->get(['s.kunjungan_id', ...array_map(fn (string $kolom): string => 's.'.$kolom, array_keys(Survei::ASPEK))]);
        $terbaca = $nilai->isNotEmpty() && $this->cukup($kunjungan->whereIn('id', $nilai->pluck('kunjungan_id')));

        return [
            'jumlah' => $jumlah,
            'lalu' => $this->bagi($this->kunjungan($awalLalu, $akhirLalu))['total'],
            'tunggu' => $this->durasi($antrian, $kunjungan, 'created_at', 'mulai_layan'),
            'nilai' => $terbaca ? round($nilai->avg('nilai'), 1) : null,
            'aspek' => $terbaca ? array_map(fn (string $kolom): ?float => ($rata = $nilai->avg($kolom)) === null ? null : round($rata, 1), array_combine(array_keys(Survei::ASPEK), array_keys(Survei::ASPEK))) : null,
            'penilaian' => $terbaca ? $nilai->count() : null,
            'grafik' => $this->grafik($kunjungan, $awal, $akhir, $periode, $jumlah),
            'loket' => $this->loket($kunjungan, $antrian, $jumlah),
            'modul' => $this->modul($awal, $akhir, $awalLalu, $akhirLalu),
        ];
    }

    private function rentangKunjungan(CarbonImmutable $awal, CarbonImmutable $akhir): Builder
    {
        return DB::table('kunjungan as k')->whereNull('k.deleted_at')->whereBetween('k.waktu_masuk', [$awal->utc(), $akhir->utc()]);
    }

    private function kunjungan(CarbonImmutable $awal, CarbonImmutable $akhir): Collection
    {
        return $this->rentangKunjungan($awal, $akhir)->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
            ->select(['k.id', 'k.waktu_masuk', 'k.booking_id'])->selectRaw(RekapLayanan::IDENTITAS.' as orang')->get();
    }

    private function cukup(Collection $baris): bool
    {
        return ! $this->ringkas || $baris->isEmpty() || $baris->pluck('orang')->map(fn (mixed $orang): string => (string) $orang)->unique()->count() >= 5;
    }

    /** @return array{online: ?int, onsite: ?int, total: ?int} */
    private function bagi(Collection $kunjungan): array
    {
        [$online, $onsite] = $kunjungan->partition(fn (object $k): bool => $k->booking_id !== null);
        $rinci = $this->cukup($online) && $this->cukup($onsite);

        return [
            'online' => $rinci ? $online->count() : null,
            'onsite' => $rinci ? $onsite->count() : null,
            'total' => $this->cukup($kunjungan) ? $kunjungan->count() : null,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $baris
     * @param  array{online: ?int, onsite: ?int, total: ?int}  $jumlah
     * @return list<array<string, mixed>>
     */
    private function samarkan(array $baris, array $jumlah): array
    {
        if (! $this->ringkas) {
            return $baris;
        }
        if ($jumlah['online'] === null || in_array(null, array_column($baris, 'online'), true)) {
            $baris = array_map(fn (array $b): array => ['online' => null, 'onsite' => null] + $b, $baris);
        }
        $tersembunyi = array_filter($baris, fn (array $b): bool => $b['total'] === null);
        $terlihat = array_filter($baris, fn (array $b): bool => (int) $b['total'] > 0);
        if (count($tersembunyi) === 1 && $terlihat) {
            // Satu baris kosong saja masih dapat dihitung dari jumlah keseluruhan.
            $kunci = array_search(min(array_column($terlihat, 'total')), array_map(fn (array $b): ?int => $b['total'], $baris), true);
            $baris[$kunci] = ['online' => null, 'onsite' => null, 'total' => null] + $baris[$kunci];
        }

        return $baris;
    }

    /** @return list<array{label: string, lengkap: string, online: ?int, onsite: ?int, total: ?int}> */
    private function grafik(Collection $kunjungan, CarbonImmutable $awal, CarbonImmutable $akhir, string $periode, array $jumlah): array
    {
        $kelompok = $kunjungan->groupBy(fn (object $k): int => (int) Layanan::waktu($k->waktu_masuk, match ($periode) {
            'tahunan' => 'n', 'bulanan' => 'j', default => 'G',
        }));
        $rentang = match ($periode) {
            'tahunan' => range(1, 12),
            'bulanan' => range(1, $akhir->day),
            default => range(min(7, $kelompok->keys()->min() ?? 7), max(16, $kelompok->keys()->max() ?? 16)),
        };
        $baris = [];
        foreach ($rentang as $urut) {
            [$label, $lengkap] = match ($periode) {
                'tahunan' => [$awal->month($urut)->translatedFormat('M'), $awal->month($urut)->translatedFormat('F Y')],
                'bulanan' => [(string) $urut, $awal->day($urut)->translatedFormat('l, j F')],
                default => [str_pad((string) $urut, 2, '0', STR_PAD_LEFT), sprintf('Pukul %02d.00–%02d.59', $urut, $urut)],
            };
            $baris[] = compact('label', 'lengkap') + $this->bagi($kelompok->get($urut, collect()));
        }

        return $this->samarkan($baris, $jumlah);
    }

    /** Kunjungan yang dialihkan ke loket lain dihitung di setiap layanan yang didatangi. */
    private function loket(Collection $kunjungan, Collection $antrian, array $jumlah): array
    {
        $baris = [];
        foreach (DB::table('jenis_layanan')->orderBy('id')->pluck('nama', 'id') as $id => $nama) {
            $nomor = $antrian->where('jenis_layanan_id', $id);
            $datang = $kunjungan->whereIn('id', $nomor->pluck('kunjungan_id')->unique());
            $baris[] = ['nama' => $nama] + $this->bagi($datang) + [
                'tunggu' => $this->durasi($nomor, $datang, 'created_at', 'mulai_layan'),
                'lama' => $this->durasi($nomor, $datang, 'mulai_layan', 'selesai_pada'),
            ];
        }
        $lain = $kunjungan->whereNotIn('id', $antrian->pluck('kunjungan_id')->unique());
        $baris[] = ['nama' => 'Bertemu pegawai dan tamu lain'] + $this->bagi($lain) + ['tunggu' => null, 'lama' => null];

        return $this->samarkan($baris, $jumlah);
    }

    private function durasi(Collection $nomor, Collection $kunjungan, string $awal, string $akhir): ?float
    {
        $lengkap = $nomor->whereNotNull($awal)->whereNotNull($akhir);

        return $this->cukup($kunjungan->whereIn('id', $lengkap->pluck('kunjungan_id'))) ? Layanan::durasi($lengkap, $awal, $akhir) : null;
    }

    /** @return list<array{modul: string, nama: string, acuan: string, masuk: ?int, selesai: ?int, berjalan: ?int, batal: ?int, lalu: ?int}> */
    private function modul(CarbonImmutable $awal, CarbonImmutable $akhir, CarbonImmutable $awalLalu, CarbonImmutable $akhirLalu): array
    {
        $baris = [];
        foreach (array_diff_key(RekapLayanan::SUMBER, ['kunjungan' => true]) as $modul => [$tabel, $tanggal, $orang, $acuan]) {
            $ambil = function (CarbonImmutable $dari, CarbonImmutable $sampai) use ($modul, $tabel, $tanggal, $orang): Collection {
                $query = DB::table($tabel)->whereNull("$tabel.deleted_at")->whereBetween("$tabel.$tanggal", [$dari->utc(), $sampai->utc()])->select("$tabel.status");
                if ($modul === 'booking') {
                    $query->join('pengunjung as p', 'p.id', '=', 'booking.pengunjung_id');
                    $orang = RekapLayanan::IDENTITAS;
                } elseif ($modul === 'peminjaman') {
                    $query->addSelect('jenis');
                    $orang = "case when jenis = 'sewa' then no_wa else pemohon_id end";
                }

                return $query->selectRaw("$orang as orang")->get();
            };
            [$kini, $lalu] = [$ambil($awal, $akhir), $ambil($awalLalu, $akhirLalu)];
            $bagian = $modul === 'peminjaman' ? ['Peminjaman aset' => 'pinjam', 'Sewa dari luar' => 'sewa'] : [RekapLayanan::MODUL[$modul] => null];
            foreach ($bagian as $nama => $jenis) {
                $pilih = fn (Collection $data): Collection => $jenis ? $data->where('jenis', $jenis) : $data;
                $data = $pilih($kini);
                $baris[] = compact('modul', 'nama', 'acuan') + $this->tahap(
                    $data, $data->whereIn('status', self::SELESAI[$modul]), $data->whereIn('status', self::BATAL), $pilih($lalu));
            }
            if ($modul === 'paket') {
                array_push($baris, ...$this->surat($awal, $akhir, $awalLalu, $akhirLalu));
            }
        }

        return $baris;
    }

    /** @return array{masuk: ?int, selesai: ?int, berjalan: ?int, batal: ?int, lalu: ?int} */
    private function tahap(Collection $data, Collection $selesai, Collection $batal, Collection $lalu): array
    {
        $berjalan = $data->count() - $selesai->count() - $batal->count();
        $sisa = $data->diffKeys($selesai)->diffKeys($batal);
        $rinci = $this->cukup($selesai) && $this->cukup($batal) && $this->cukup($sisa);

        return [
            'masuk' => $this->cukup($data) ? $data->count() : null,
            'selesai' => $rinci ? $selesai->count() : null,
            'berjalan' => $rinci ? $berjalan : null,
            'batal' => $rinci ? $batal->count() : null,
            'lalu' => $this->cukup($lalu) ? $lalu->count() : null,
        ];
    }

    /** Surat tidak mencatat orang, sehingga tiap surat dihitung sebagai satu. */
    private function surat(CarbonImmutable $awal, CarbonImmutable $akhir, CarbonImmutable $awalLalu, CarbonImmutable $akhirLalu): array
    {
        $baris = [];
        foreach (['Surat masuk' => ['surat_masuk', 'tanggal_terima', 'Tanggal terima', 'diarsipkan_pada'], 'Surat keluar' => ['surat_keluar', 'tanggal_surat', 'Tanggal surat', 'nomor_surat']] as $nama => [$tabel, $tanggal, $acuan, $tuntas]) {
            $ambil = fn (CarbonImmutable $dari, CarbonImmutable $sampai): Collection => DB::table($tabel)->whereNull('deleted_at')
                ->whereBetween($tanggal, [$dari->toDateString(), $sampai->toDateString()])->get(['id as orang', "$tuntas as tuntas"]);
            $data = $ambil($awal, $akhir);
            $baris[] = ['modul' => 'surat'] + compact('nama', 'acuan') + $this->tahap($data, $data->whereNotNull('tuntas'), collect(), $ambil($awalLalu, $akhirLalu));
        }

        return $baris;
    }
}
