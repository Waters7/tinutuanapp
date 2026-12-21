<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class JenisLayanan extends Model
{
    protected $table = 'jenis_layanan';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
