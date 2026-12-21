<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class FormatNomor extends Model
{
    protected $table = 'format_nomor';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
