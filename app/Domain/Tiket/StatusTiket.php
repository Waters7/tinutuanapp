<?php

namespace App\Domain\Tiket;

enum StatusTiket: string
{
    case Belum = 'belum';
    case Proses = 'proses';
    case Selesai = 'selesai';

    public function berikutnya(): ?self
    {
        return self::cases()[array_search($this, self::cases(), true) + 1] ?? null;
    }
}
