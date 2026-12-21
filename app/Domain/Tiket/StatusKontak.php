<?php

namespace App\Domain\Tiket;

enum StatusKontak: string
{
    case Belum = 'belum';
    case Terhubung = 'terhubung';
    case TidakAktif = 'tidak_aktif';

    public function berikutnya(): ?self
    {
        return self::cases()[array_search($this, self::cases(), true) + 1] ?? null;
    }
}
