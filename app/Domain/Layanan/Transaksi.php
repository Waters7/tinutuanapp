<?php

namespace App\Domain\Layanan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class Transaksi extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'dibuat_oleh', 'deleted_at'];

    protected static function booted(): void
    {
        static::creating(function ($record) {
            $record->dibuat_oleh = auth()->id();
        });
        static::updated(function ($record) {
            if ($record->wasChanged('status')) {
                audit($record->getTable().'.status', [
                    'id' => $record->id, 'status' => $record->getRawOriginal('status'), 'baru' => $record->status,
                ]);
            }
        });
        static::deleted(fn ($record) => audit($record->getTable().'.hapus', ['id' => $record->id]));
    }
}
