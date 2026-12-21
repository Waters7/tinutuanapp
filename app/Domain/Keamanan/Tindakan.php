<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;

class Tindakan extends Transaksi
{
    protected $table = 'tindak_lanjut';
}
