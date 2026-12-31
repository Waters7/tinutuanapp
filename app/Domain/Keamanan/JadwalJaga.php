<?php

namespace App\Domain\Keamanan;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Nama petugas ditulis manual dan tidak terhubung ke data pegawai. */
class JadwalJaga extends Model
{
    /** Kode yang diisi pada tabel jadwal. Tanda hubung berarti belum diisi. */
    public const KODE = ['P' => 'Pagi', 'S' => 'Siang', 'M' => 'Malam', 'L' => 'Libur'];

    public const KOSONG = '-';

    /** Batas petugas dalam satu pos setiap bulan. */
    public const BATAS = 40;

    protected $table = 'jadwal_jaga';

    protected $guarded = ['id'];

    /** @return Collection<int, self> */
    public static function daftar(int $pos, string $bulan): Collection
    {
        return self::where('pos_jaga_id', $pos)->where('bulan', $bulan)->orderBy('urutan')->get();
    }

    public function kode(int $tanggal): string
    {
        return $this->pola[$tanggal - 1] ?? self::KOSONG;
    }

    /**
     * Petugas yang mendapat suatu shift pada suatu tanggal, dikelompokkan menurut pos.
     *
     * @return Collection<int, Collection<int, string>>
     */
    public static function petugas(string $kode, CarbonImmutable $tanggal): Collection
    {
        return self::where('bulan', $tanggal->format('Y-m'))->orderBy('urutan')->get()
            ->filter(fn (self $baris): bool => $baris->kode($tanggal->day) === $kode)
            ->groupBy('pos_jaga_id')->map->pluck('nama');
    }

    /**
     * Kode jaga seorang petugas selama beberapa hari. Nama di jadwal diketik manual, sehingga huruf besar dan spasi
     * diabaikan. Petugas yang tercantum di dua pos memakai shift jaganya, bukan liburnya.
     *
     * @return array<string, string> kode menurut tanggal
     */
    public static function milik(string $nama, CarbonImmutable $awal, int $hari): array
    {
        $rapi = fn (string $satu): string => mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($satu)));
        $semua = self::rentangHari($awal, $hari);
        $baris = self::whereIn('bulan', self::bulan($semua))->get()->filter(fn (self $satu): bool => $rapi($satu->nama) === $rapi($nama))->groupBy('bulan');

        return $semua->mapWithKeys(fn (CarbonImmutable $tanggal): array => [
            $tanggal->toDateString() => $baris->get($tanggal->format('Y-m'), collect())->map(fn (self $satu): string => $satu->kode($tanggal->day))
                ->sortBy(fn (string $kode): int => (int) strpos('PSML-', $kode))->first() ?? self::KOSONG,
        ])->all();
    }

    /**
     * Pos yang masih mempunyai shift tanpa petugas, supaya kepala keamanan dapat mengisinya lebih awal.
     *
     * @param  Collection<int, string>  $semuaPos  nama pos menurut id
     * @return list<array{pos: int, nama: string, bulan: string, catatan: string}>
     */
    public static function belumTerisi(Collection $semuaPos, CarbonImmutable $kini, int $hari): array
    {
        $semua = self::rentangHari($kini, $hari);
        $baris = self::whereIn('bulan', self::bulan($semua))->get()->groupBy(fn (self $satu): string => $satu->pos_jaga_id.'|'.$satu->bulan);
        $hasil = [];
        foreach ($semuaPos as $pos => $nama) {
            $kosong = [];
            $tanpaJadwal = null;
            foreach ($semua as $tanggal) {
                $jadwal = $baris->get($pos.'|'.$tanggal->format('Y-m'));
                if (! $jadwal) {
                    $tanpaJadwal ??= $tanggal;

                    continue;
                }
                foreach (ShiftJaga::aktif() as $kode => $shift) {
                    if (ShiftJaga::rentang($shift, $tanggal)[1]->gt($kini) && ! $jadwal->contains(fn (self $satu): bool => $satu->kode($tanggal->day) === $kode)) {
                        $kosong[] = [$tanggal, $shift['nama']];
                    }
                }
            }
            if ($kosong || $tanpaJadwal) {
                $hasil[] = ['pos' => $pos, 'nama' => $nama, 'bulan' => ($kosong[0][0] ?? $tanpaJadwal)->format('Y-m'), 'catatan' => implode('. ', array_filter([
                    $kosong ? count($kosong).' shift tanpa petugas, mulai '.$kosong[0][0]->locale('id')->translatedFormat('l, j M').' shift '.$kosong[0][1] : null,
                    $tanpaJadwal ? 'Jadwal '.$tanpaJadwal->locale('id')->translatedFormat('F Y').' belum diisi' : null,
                ]))];
            }
        }

        return $hasil;
    }

    /** @return Collection<int, CarbonImmutable> */
    private static function rentangHari(CarbonImmutable $awal, int $hari): Collection
    {
        return collect(range(0, $hari - 1))->map(fn (int $urutan): CarbonImmutable => $awal->startOfDay()->addDays($urutan));
    }

    /**
     * @param  Collection<int, CarbonImmutable>  $semua
     * @return list<string>
     */
    private static function bulan(Collection $semua): array
    {
        return $semua->map(fn (CarbonImmutable $tanggal): string => $tanggal->format('Y-m'))->unique()->values()->all();
    }

    /**
     * Petugas yang sedang bertugas di semua pos.
     *
     * @return Collection<int, Collection<int, string>>
     */
    public static function bertugas(CarbonImmutable $waktu): Collection
    {
        $hasil = collect();
        foreach (ShiftJaga::berlangsung($waktu) as $kode => $tanggal) {
            foreach (self::petugas($kode, $tanggal) as $pos => $nama) {
                $hasil[$pos] = $hasil->get($pos, collect())->merge($nama)->unique()->values();
            }
        }

        return $hasil;
    }
}
