<?php

namespace App\Domain\Kalender;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LiburNasional
{
    /**
     * Tanggal merah yang belum pernah dipasang. Agenda yang sudah diubah atau dihapus pengelola tidak dipasang ulang.
     *
     * @return Collection<string, array{string, string, string}>
     */
    public static function belumTerpasang(): Collection
    {
        $daftar = collect(config('libur'))->keyBy(fn (array $libur): string => 'libur-'.$libur[0]);

        return $daftar->except(Agenda::withTrashed()->whereIn('ref_eksternal', $daftar->keys())->pluck('ref_eksternal'));
    }

    public static function pasang(): int
    {
        return DB::transaction(function (): int {
            $libur = self::belumTerpasang();
            foreach ($libur as $referensi => [$mulai, $selesai, $judul]) {
                Agenda::create([
                    'judul' => $judul, 'jenis' => 'libur', 'mulai' => $mulai, 'selesai' => $selesai, 'memblokir_layanan' => true,
                    'warna' => Agenda::WARNA['libur'], 'sumber' => 'manual', 'ref_eksternal' => $referensi, 'dibuat_oleh' => auth()->id(),
                ]);
            }
            audit('kalender.libur', ['jumlah' => $libur->count()]);

            return $libur->count();
        });
    }
}
