<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
