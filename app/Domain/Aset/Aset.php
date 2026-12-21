<?php

namespace App\Domain\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Aset extends Model
{
    public const JENIS = ['ruangan', 'kendaraan', 'peralatan'];

    protected $table = 'aset';

    protected $guarded = ['id'];

    public function tarif(): HasOne
    {
        return $this->hasOne(Tarif::class);
    }
}
