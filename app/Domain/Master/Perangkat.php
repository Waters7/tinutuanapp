<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class Perangkat extends Model
{
    protected $table = 'perangkat';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
