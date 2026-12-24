<?php

namespace App\Domain\Paket;

use App\Domain\Layanan\Transaksi;

class Paket extends Transaksi
{
    protected $table = 'paket';

    protected $casts = ['tiba_pada' => 'datetime', 'diambil_pada' => 'datetime', 'wa_dikirim_pada' => 'datetime', 'wa_pengingat_terakhir' => 'datetime'];

    public function lewatTigaHari(): bool
    {
        return $this->status === StatusPaket::BelumDiambil->value && $this->tiba_pada->lt(now()->subDays(3));
    }
}
