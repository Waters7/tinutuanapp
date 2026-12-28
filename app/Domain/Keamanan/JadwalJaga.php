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
