<?php

namespace App\Domain\Integrasi;

use Illuminate\Support\Facades\DB;

class ImporExcelLulusan implements SumberDataLulusan
{
    public function cari(string $nim): ?object
    {
        return DB::table('mahasiswa_alumni as m')->leftJoin('prodi as p', 'p.kode', '=', 'm.prodi_kode')
            ->where('m.nim', $nim)->first(['m.*', 'p.nama as prodi']);
    }
}
