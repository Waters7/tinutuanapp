<?php

namespace App\Domain\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Aset extends Model
{
    public const JENIS = ['ruangan', 'kendaraan', 'peralatan'];

    protected $table = 'aset';

    protected $guarded = ['id'];

    public function tarif(): HasOne
    {
        return $this->hasOne(Tarif::class);
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function siapDiserahkan(): int
    {
        if (! $this->aktif) {
            return 0;
        }
        $dipakai = Peminjaman::where('aset_id', $this->id)->where('status', Status::Dipakai)->count();

        return max(0, $this->unit_jumlah - $dipakai);
    }
}
