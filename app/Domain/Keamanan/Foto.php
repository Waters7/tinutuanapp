<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;

class Foto extends Transaksi
{
    protected $table = 'foto_kejadian';
}
