<?php

namespace App\Domain\Kunjungan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Antrian extends Model
{
    use SoftDeletes;

    protected $table = 'antrian';

    protected $guarded = ['id'];

    protected $casts = ['status' => StatusAntrian::class, 'dari_booking' => 'boolean'];
}
