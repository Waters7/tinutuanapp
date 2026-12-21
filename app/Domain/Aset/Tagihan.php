<?php

namespace App\Domain\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tagihan extends Model
{
    use SoftDeletes;

    protected $table = 'pembayaran_sewa';

    protected $guarded = ['id'];

    protected $casts = ['jatuh_tempo' => 'immutable_datetime'];
}
