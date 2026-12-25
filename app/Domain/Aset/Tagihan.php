<?php

namespace App\Domain\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tagihan extends Model
{
    use SoftDeletes;

    protected $table = 'pembayaran_sewa';

    protected $guarded = ['id'];

    protected $casts = ['jatuh_tempo' => 'immutable_datetime'];

    public function menungguBukti(): bool
    {
        return $this->status === 'ditolak' || ($this->status === 'menunggu' && ! $this->bukti_path);
    }

    public function dapatDiunggah(): bool
    {
        return $this->menungguBukti() && ! $this->jatuh_tempo->isPast();
    }

    public function keterangan(): string
    {
        return match (true) {
            $this->status === 'terverifikasi' => 'Pembayaran terverifikasi',
            ! $this->menungguBukti() => 'Menunggu verifikasi keuangan',
            $this->jatuh_tempo->isPast() => 'Batas pembayaran telah lewat',
            $this->status === 'ditolak' => 'Bukti pembayaran ditolak',
            default => 'Menunggu pembayaran',
        };
    }
}
