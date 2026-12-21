<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }
}
