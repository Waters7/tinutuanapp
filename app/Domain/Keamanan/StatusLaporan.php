<?php

namespace App\Domain\Keamanan;

enum StatusLaporan: string
{
    case Baru = 'baru';
    case Ditindaklanjuti = 'ditindaklanjuti';
    case Selesai = 'selesai';

    public function berikutnya(): ?self
    {
        return self::cases()[array_search($this, self::cases(), true) + 1] ?? null;
    }
}
