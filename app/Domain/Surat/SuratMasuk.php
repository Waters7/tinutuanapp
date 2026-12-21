<?php

namespace App\Domain\Surat;

use App\Domain\Layanan\Transaksi;

class SuratMasuk extends Transaksi
{
    protected $table = 'surat_masuk';

    public function disposisi()
    {
        return $this->hasMany(Disposisi::class, 'surat_masuk_id');
    }
}
