<?php

namespace App\Domain\Integrasi;

use Illuminate\Support\Facades\DB;

class ImporExcelLulusan implements SumberDataLulusan
{
    public function cari(string $nim): ?object
    {
        return DB::table('mahasiswa_alumni')->where('nim', $nim)->first();
    }
}
