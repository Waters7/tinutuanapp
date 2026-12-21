<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class Prodi extends Model
{
    protected $table = 'prodi';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
