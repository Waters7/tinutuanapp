<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class Loket extends Model
{
    protected $table = 'loket';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
