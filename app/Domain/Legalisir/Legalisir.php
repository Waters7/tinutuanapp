<?php

namespace App\Domain\Legalisir;

use App\Domain\Layanan\Transaksi;

class Legalisir extends Transaksi
{
    protected $table = 'legalisir';

    public function dapatDikoreksi(): bool
    {
        return in_array($this->status, [StatusLegalisir::Diterima->value, StatusLegalisir::Diproses->value], true);
    }
}
