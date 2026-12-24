<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;
use App\Domain\Master\PosJaga;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Laporan extends Transaksi
{
    protected $table = 'laporan_kejadian';

    protected $casts = ['waktu_kejadian' => 'datetime'];

    public function pos(): BelongsTo
    {
        return $this->belongsTo(PosJaga::class, 'pos_jaga_id');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(Foto::class, 'laporan_kejadian_id');
    }

    public function berita(): HasOne
    {
        return $this->hasOne(Berita::class, 'laporan_kejadian_id');
    }

    public function tindakan(): HasMany
    {
        return $this->hasMany(Tindakan::class, 'laporan_kejadian_id')->orderBy('id');
    }
}
