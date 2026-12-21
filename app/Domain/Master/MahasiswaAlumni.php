<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class MahasiswaAlumni extends Model
{
    protected $table = 'mahasiswa_alumni';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];
}
