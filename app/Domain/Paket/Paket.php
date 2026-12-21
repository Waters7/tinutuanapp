<?php

namespace App\Domain\Paket;

use App\Domain\Layanan\Transaksi;

class Paket extends Transaksi
{
    protected $table = 'paket';

    protected $casts = ['tiba_pada' => 'datetime', 'diambil_pada' => 'datetime', 'wa_dikirim_pada' => 'datetime', 'wa_pengingat_terakhir' => 'datetime'];
}
