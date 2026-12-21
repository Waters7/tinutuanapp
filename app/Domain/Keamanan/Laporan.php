<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;

class Laporan extends Transaksi
{
    protected $table = 'laporan_kejadian';

    protected $casts = ['waktu_kejadian' => 'datetime'];

    public function foto()
    {
        return $this->hasMany(Foto::class, 'laporan_kejadian_id');
    }

    public function berita()
    {
        return $this->hasOne(Berita::class, 'laporan_kejadian_id');
    }

    public function tindakan()
    {
        return $this->hasMany(Tindakan::class, 'laporan_kejadian_id');
    }
}
