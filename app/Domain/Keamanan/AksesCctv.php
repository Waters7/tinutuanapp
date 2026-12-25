<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AksesCctv extends Transaksi
{
    public const BENTUK = [
        'lihat' => 'Melihat rekaman bersama petugas',
        'salinan' => 'Meminta salinan rekaman',
        'langsung' => 'Memantau kamera secara langsung',
    ];

    protected $table = 'akses_cctv';

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime', 'diputuskan_pada' => 'datetime', 'diserahkan_pada' => 'datetime'];

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function penyerah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diserahkan_oleh');
    }

    public function keadaan(): StatusCctv
    {
        return StatusCctv::from($this->status);
    }

    public function rentang(): string
    {
        [$mulai, $selesai] = [$this->mulai->tz('Asia/Makassar'), $this->selesai->tz('Asia/Makassar')];

        return $mulai->translatedFormat('j M Y H.i').' – '.$selesai->translatedFormat($mulai->isSameDay($selesai) ? 'H.i' : 'j M Y H.i').' WITA';
    }
}
