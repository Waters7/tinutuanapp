<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
{
    protected $table = 'unit_kerja';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
