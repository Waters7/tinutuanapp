<?php

namespace App\Domain\Aset;

use Illuminate\Database\Eloquent\Model;

class Tarif extends Model
{
    protected $table = 'tarif_sewa';

    protected $guarded = ['id'];
}
