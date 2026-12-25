<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;
use App\Domain\Master\PosJaga;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Laporan extends Transaksi
{
    public const KATEGORI = ['pelanggaran' => 'Pelanggaran tata tertib', 'fasilitas' => 'Gangguan fasilitas', 'keamanan' => 'Kejadian keamanan', 'jaga_malam' => 'Jaga malam'];

    protected $table = 'laporan_kejadian';

    protected $casts = ['waktu_kejadian' => 'datetime', 'ada_tamu' => 'boolean', 'tamu' => 'array'];

    /** Hanya terisi pada laporan jaga malam. */
    public function ringkasanTamu(): ?string
    {
        if ($this->ada_tamu === null) {
            return null;
        }

        return $this->ada_tamu
            ? collect($this->tamu)->map(fn (array $t): string => $t['nama'].' dari '.$t['asal'].($t['identitas'] ? ' (identitas sudah dicek)' : ' (identitas belum dicek)'))->implode('; ')
            : 'Tidak ada tamu';
    }

    public function pos(): BelongsTo
    {
        return $this->belongsTo(PosJaga::class, 'pos_jaga_id');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(Foto::class, 'laporan_kejadian_id');
    }

    public function berita(): HasOne
    {
        return $this->hasOne(Berita::class, 'laporan_kejadian_id');
    }

    public function tindakan(): HasMany
    {
        return $this->hasMany(Tindakan::class, 'laporan_kejadian_id')->orderBy('id');
    }
}
