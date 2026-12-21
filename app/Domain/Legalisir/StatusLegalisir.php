<?php

namespace App\Domain\Legalisir;

enum StatusLegalisir: string
{
    case Diterima = 'diterima';
    case Diproses = 'diproses';
    case Ditandatangani = 'ditandatangani';
    case SiapDiambil = 'siap_diambil';
    case Diambil = 'diambil';

    public function berikutnya(): ?self
    {
        return self::cases()[array_search($this, self::cases(), true) + 1] ?? null;
    }
}
