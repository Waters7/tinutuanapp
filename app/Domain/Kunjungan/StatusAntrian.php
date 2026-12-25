<?php

namespace App\Domain\Kunjungan;

enum StatusAntrian: string
{
    case Menunggu = 'menunggu';
    case Dipanggil = 'dipanggil';
    case Dilayani = 'dilayani';
    case Terlewat = 'terlewat';
    case Selesai = 'selesai';

    public const AKTIF = [self::Menunggu, self::Dipanggil, self::Dilayani];
}
