<?php

namespace App\Domain\Kunjungan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kunjungan extends Model
{
    use SoftDeletes;

    protected $table = 'kunjungan';

    protected $guarded = ['id'];
}
