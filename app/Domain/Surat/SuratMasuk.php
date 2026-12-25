<?php

namespace App\Domain\Surat;

use App\Domain\Layanan\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratMasuk extends Transaksi
{
    protected $table = 'surat_masuk';

    protected $casts = ['diarsipkan_pada' => 'immutable_datetime'];

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pengarsip(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diarsipkan_oleh');
    }

    public function disposisi()
    {
        return $this->hasMany(Disposisi::class, 'surat_masuk_id');
    }
}
