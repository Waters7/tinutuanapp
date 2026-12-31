<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;

class PosJaga extends Model
{
    protected $table = 'pos_jaga';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];

    /** Diturunkan dari kunci aplikasi, sehingga tidak tersimpan di basis data dan berganti bersama versinya. */
    public function kunciQr(): string
    {
        return substr(hash_hmac('sha256', 'masuk-pos|'.$this->id.'|'.$this->versi_qr, (string) config('app.key')), 0, 32);
    }

    public function tautanQr(): string
    {
        return route('security.pos', [$this->id, $this->kunciQr()]);
    }
}
