<?php

namespace App\Domain\Master;

use App\Domain\Kalender\Agenda;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Jam buka dan istirahat loket per hari dalam WITA. Hari 1 adalah Senin dan 7 adalah Minggu.
 *
 * @phpstan-type Jam array{aktif: bool, buka: string, tutup: string, istirahat_mulai: ?string, istirahat_selesai: ?string}
 */
class JamOperasional
{
    public const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Lama satu jadwal booking dalam menit. */
    public const SELANG = 30;

    private const KOLOM = ['aktif', 'buka', 'tutup', 'istirahat_mulai', 'istirahat_selesai'];

    private const BAWAAN = [
        1 => [true, '08:00', '16:00', '12:00', '13:00'],
        2 => [true, '08:00', '16:00', '12:00', '13:00'],
        3 => [true, '08:00', '16:00', '12:00', '13:00'],
        4 => [true, '08:00', '16:00', '12:00', '13:00'],
        5 => [true, '08:00', '16:00', '11:30', '13:00'],
        6 => [false, '08:00', '12:00', null, null],
        7 => [false, '08:00', '12:00', null, null],
    ];

    /** @return array<int, Jam> */
    public static function semua(): array
    {
        $tersimpan = DB::table('jam_operasional')->get()->keyBy('hari');
        $semua = [];
        foreach (self::BAWAAN as $hari => $bawaan) {
            $jam = array_combine(self::KOLOM, $bawaan);
            if ($baris = $tersimpan->get($hari)) {
                foreach (self::KOLOM as $kolom) {
                    $jam[$kolom] = $kolom === 'aktif' ? (bool) $baris->aktif : $baris->$kolom;
                }
            }
            $semua[$hari] = $jam;
        }

        return $semua;
    }

    /** @param  array<int, Jam>  $semua */
    public static function simpan(array $semua): void
    {
        DB::table('jam_operasional')->upsert(
            array_map(fn (int $hari): array => ['hari' => $hari] + $semua[$hari] + ['created_at' => now('UTC'), 'updated_at' => now('UTC')], array_keys($semua)),
            ['hari'], [...self::KOLOM, 'updated_at'],
        );
    }

    /**
     * Rentang loket melayani dalam sehari, terpisah oleh istirahat.
     *
     * @param  Jam  $jam
     * @return list<array{string, string}>
     */
    private static function sesi(array $jam): array
    {
        $sesi = $jam['istirahat_mulai'] && $jam['istirahat_selesai']
            ? [[$jam['buka'], $jam['istirahat_mulai']], [$jam['istirahat_selesai'], $jam['tutup']]]
            : [[$jam['buka'], $jam['tutup']]];

        return array_values(array_filter($sesi, fn (array $rentang): bool => $rentang[0] < $rentang[1]));
    }

    /**
     * Jadwal booking yang selesai sebelum istirahat atau tutup.
     *
     * @param  Jam  $jam
     * @return list<string>
     */
    public static function slot(array $jam): array
    {
        $menit = fn (string $pukul): int => (int) substr($pukul, 0, 2) * 60 + (int) substr($pukul, 3, 2);
        $slot = [];
        foreach (self::sesi($jam) as [$mulai, $selesai]) {
            for ($m = $menit($mulai); $m + self::SELANG <= $menit($selesai); $m += self::SELANG) {
                $slot[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
            }
        }

        return $slot;
    }

    public static function melayani(CarbonInterface $saat): bool
    {
        $jam = self::semua()[$saat->dayOfWeekIso];

        return $jam['aktif'] && in_array($saat->format('H:i'), self::slot($jam), true);
    }

    /** @return array{buka: bool, pesan: string} */
    public static function keadaan(): array
    {
        $sekarang = CarbonImmutable::now('Asia/Makassar');
        $pukul = $sekarang->format('H:i');
        $semua = self::semua();
        $libur = Agenda::where('memblokir_layanan', true)->where('mulai', '<=', $sekarang->addDays(14)->toDateString())
            ->where('selesai', '>=', $sekarang->toDateString())->get(['mulai', 'selesai']);
        for ($i = 0; $i <= 14; $i++) {
            $hari = $sekarang->addDays($i);
            $tanggal = $hari->toDateString();
            $jam = $semua[$hari->dayOfWeekIso];
            if (! $jam['aktif'] || $libur->contains(fn (Agenda $a): bool => $a->mulai <= $tanggal && $a->selesai >= $tanggal)) {
                continue;
            }
            foreach (self::sesi($jam) as $urutan => [$mulai, $selesai]) {
                if ($i === 0 && $pukul >= $selesai) {
                    continue;
                }
                if ($i === 0 && $pukul >= $mulai) {
                    return ['buka' => true, 'pesan' => 'Loket buka sampai pukul '.self::tulis($selesai)];
                }
                $kapan = match ($i) {
                    0 => '', 1 => 'besok ', default => $hari->locale('id')->translatedFormat('l, j F').' ',
                };
                $awal = $i === 0 ? ($urutan > 0 ? 'Loket istirahat' : 'Loket belum buka') : 'Loket tutup';

                return ['buka' => false, 'pesan' => $awal.'. Buka '.($i === 0 && $urutan === 0 ? '' : 'lagi ').$kapan.'pukul '.self::tulis($mulai)];
            }
        }

        return ['buka' => false, 'pesan' => 'Loket tutup'];
    }

    /**
     * Hari berurutan dengan jam yang sama ditulis sekali.
     *
     * @return list<string>
     */
    public static function ringkas(): array
    {
        $kelompok = [];
        foreach (self::semua() as $hari => $jam) {
            if (! $jam['aktif']) {
                continue;
            }
            $akhir = array_key_last($kelompok);
            if ($akhir !== null && $kelompok[$akhir]['sampai'] === $hari - 1 && $kelompok[$akhir]['jam'] === $jam) {
                $kelompok[$akhir]['sampai'] = $hari;
            } else {
                $kelompok[] = ['dari' => $hari, 'sampai' => $hari, 'jam' => $jam];
            }
        }

        return array_map(function (array $k): string {
            $jam = $k['jam'];

            return self::HARI[$k['dari']].($k['sampai'] > $k['dari'] ? '–'.self::HARI[$k['sampai']] : '')
                .' '.self::tulis($jam['buka']).'–'.self::tulis($jam['tutup'])
                .($jam['istirahat_mulai'] ? ', istirahat '.self::tulis($jam['istirahat_mulai']).'–'.self::tulis($jam['istirahat_selesai']) : '');
        }, $kelompok);
    }

    private static function tulis(string $pukul): string
    {
        return str_replace(':', '.', $pukul);
    }
}
