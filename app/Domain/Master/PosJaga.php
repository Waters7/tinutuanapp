<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class PosJaga extends Model
{
    protected $table = 'pos_jaga';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
