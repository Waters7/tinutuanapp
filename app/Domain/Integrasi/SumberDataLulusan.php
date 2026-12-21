<?php

namespace App\Domain\Integrasi;

interface SumberDataLulusan
{
    public function cari(string $nim): ?object;
}
