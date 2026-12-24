<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tindakan extends Transaksi
{
    protected $table = 'tindak_lanjut';

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh');
    }
}
