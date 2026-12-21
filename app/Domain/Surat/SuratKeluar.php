<?php

namespace App\Domain\Surat;

use App\Domain\Layanan\Transaksi;

class SuratKeluar extends Transaksi
{
    protected $table = 'surat_keluar';
}
