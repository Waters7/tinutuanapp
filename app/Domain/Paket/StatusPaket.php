<?php

namespace App\Domain\Paket;

enum StatusPaket: string
{
    case BelumDiambil = 'belum_diambil';
    case Diambil = 'diambil';

    public function berikutnya(): ?self
    {
        return self::cases()[array_search($this, self::cases(), true) + 1] ?? null;
    }
}
