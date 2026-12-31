<?php

namespace App\Domain\Keamanan;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Jam shift jaga dalam WITA. Shift yang selesai lebih awal daripada mulainya berakhir keesokan hari.
 *
 * @phpstan-type Shift array{nama: string, aktif: bool, mulai: string, selesai: string}
 */
class ShiftJaga
{
    private const BAWAAN = ['P' => ['Pagi', '07:00', '15:00'], 'S' => ['Siang', '15:00', '23:00'], 'M' => ['Malam', '23:00', '07:00']];

    /** @return array<string, Shift> */
    public static function semua(): array
    {
        $tersimpan = DB::table('shift_jaga')->get()->keyBy('kode');
        $semua = [];
        foreach (self::BAWAAN as $kode => [$nama, $mulai, $selesai]) {
            $baris = $tersimpan->get($kode);
            $semua[$kode] = ['nama' => $nama, 'aktif' => (bool) ($baris->aktif ?? true), 'mulai' => $baris->mulai ?? $mulai, 'selesai' => $baris->selesai ?? $selesai];
        }

        return $semua;
    }

    /** @return array<string, Shift> */
    public static function aktif(): array
    {
        return array_filter(self::semua(), fn (array $shift): bool => $shift['aktif']);
    }

    /** @param  array<string, array{aktif: bool, mulai: string, selesai: string}>  $semua */
    public static function simpan(array $semua): void
    {
        DB::table('shift_jaga')->upsert(
            array_map(fn (string $kode, array $shift): array => ['kode' => $kode] + $shift, array_keys($semua), $semua),
            ['kode'], ['aktif', 'mulai', 'selesai'],
        );
    }

    /** @param  Shift  $shift */
    public static function jam(array $shift): string
    {
        return str_replace(':', '.', $shift['mulai'].'–'.$shift['selesai']);
    }

    /**
     * Waktu mulai dan selesai satu shift pada tanggal jadwalnya.
     *
     * @param  Shift  $shift
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function rentang(array $shift, CarbonImmutable $tanggal): array
    {
        $mulai = $tanggal->setTimeFromTimeString($shift['mulai']);
        $selesai = $tanggal->setTimeFromTimeString($shift['selesai']);

        return [$mulai, $selesai->lte($mulai) ? $selesai->addDay() : $selesai];
    }

    /**
     * Shift yang mulai paling dekat setelah suatu waktu.
     *
     * @return array{kode: string, nama: string, mulai: CarbonImmutable}|null
     */
    public static function berikutnya(CarbonImmutable $waktu): ?array
    {
        $waktu = $waktu->setTimezone('Asia/Makassar');
        $hasil = null;
        foreach (self::aktif() as $kode => $shift) {
            [$mulai] = self::rentang($shift, $waktu);
            $mulai = $mulai->lte($waktu) ? $mulai->addDay() : $mulai;
            if (! $hasil || $mulai->lt($hasil['mulai'])) {
                $hasil = ['kode' => $kode, 'nama' => $shift['nama'], 'mulai' => $mulai];
            }
        }

        return $hasil;
    }

    /**
     * Shift yang berlangsung pada suatu waktu beserta tanggal jadwalnya. Dini hari masih memakai jadwal malam kemarin.
     *
     * @return array<string, CarbonImmutable>
     */
    public static function berlangsung(CarbonImmutable $waktu): array
    {
        $waktu = $waktu->setTimezone('Asia/Makassar');
        $jam = $waktu->format('H:i');
        $hasil = [];
        foreach (self::aktif() as $kode => ['mulai' => $mulai, 'selesai' => $selesai]) {
            if ($mulai < $selesai ? $jam >= $mulai && $jam < $selesai : $jam >= $mulai) {
                $hasil[$kode] = $waktu->startOfDay();
            } elseif ($mulai >= $selesai && $jam < $selesai) {
                $hasil[$kode] = $waktu->startOfDay()->subDay();
            }
        }

        return $hasil;
    }
}
