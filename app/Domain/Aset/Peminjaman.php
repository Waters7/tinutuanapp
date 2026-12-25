<?php

namespace App\Domain\Aset;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Peminjaman extends Model
{
    use SoftDeletes;

    protected $table = 'peminjaman';

    protected $guarded = ['id'];

    protected $hidden = ['akses_hash', 'no_wa', 'surat_path'];

    protected $casts = ['mulai' => 'immutable_datetime', 'selesai' => 'immutable_datetime', 'status' => Status::class, 'tawaran' => 'array'];

    public function jadwalTawaran(): ?string
    {
        if (! $this->tawaran) {
            return null;
        }
        $hari = CarbonImmutable::parse($this->tawaran['tanggal'], KelolaPinjaman::ZONA);
        $jam = KelolaPinjaman::SESI[$this->tawaran['sesi']];

        return $hari->translatedFormat('l, j F Y').' · '.implode('–', $jam).' WITA';
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function kunciJadwal(): string
    {
        return $this->aset_id.'-'.$this->mulai->setTimezone(KelolaPinjaman::ZONA)->toDateString();
    }

    public function tagihan(): HasOne
    {
        return $this->hasOne(Tagihan::class);
    }

    public function scopeTerisi(Builder $query, $mulai, $selesai): Builder
    {
        return $query->whereIn('status', [Status::Diajukan, Status::Diverifikasi, Status::Disetujui, Status::Dipakai])
            ->where('mulai', '<', $selesai)->where('selesai', '>', $mulai);
    }

    public function tentatif(): bool
    {
        return in_array($this->status, [Status::Diajukan, Status::Diverifikasi]);
    }

    /** Permohonan yang sudah dibayar perlu diselesaikan bersama bagian keuangan. */
    public function dapatDibatalkan(): bool
    {
        return ($this->tentatif() || ($this->status === Status::Disetujui && ($this->jenis === 'pinjam' || $this->tagihan?->menungguBukti())))
            && ! $this->selesai->isPast();
    }

    public function terlambat(): bool
    {
        return $this->status === Status::Dipakai && $this->selesai->isPast();
    }
}
