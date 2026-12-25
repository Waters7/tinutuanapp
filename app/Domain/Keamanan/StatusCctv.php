<?php

namespace App\Domain\Keamanan;

enum StatusCctv: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Diserahkan = 'diserahkan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu ketua tim',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Diserahkan => 'Akses sudah diberikan',
        };
    }
}
