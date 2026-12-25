<?php

namespace App\Domain\Aset;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Tarif extends Model
{
    protected $table = 'tarif_sewa';

    protected $guarded = ['id'];

    public function biaya(CarbonInterface $mulai, CarbonInterface $selesai): int
    {
        $pengali = $this->satuan === 'jam' ? (int) ceil($mulai->diffInHours($selesai)) : 1;

        return $this->harga * $pengali;
    }

    /** @return array<string, int> */
    public function biayaSesi(string $tanggal): array
    {
        $biaya = [];
        foreach (array_keys(KelolaPinjaman::SESI) as $sesi) {
            $biaya[$sesi] = $this->biaya(...KelolaPinjaman::rentang($tanggal, $sesi));
        }

        return $biaya;
    }
}
