<?php

namespace App\Domain\Tiket;

use App\Domain\Layanan\Transaksi;
use App\Models\User;

class Tiket extends Transaksi
{
    protected $table = 'tiket';

    protected $casts = ['tenggat' => 'date'];

    public const JENIS = ['scan' => 'Scan dokumen', 'hubungi_camaba' => 'Hubungi camaba', 'hubungi_mahasiswa' => 'Hubungi mahasiswa', 'hubungi_alumni' => 'Hubungi alumni', 'telepon_keluar' => 'Telepon keluar', 'lainnya' => 'Lainnya'];

    public function kontak()
    {
        return $this->hasMany(Kontak::class, 'tiket_id');
    }

    public function pemohon()
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
