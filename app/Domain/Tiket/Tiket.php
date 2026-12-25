<?php

namespace App\Domain\Tiket;

use App\Domain\Layanan\Transaksi;
use App\Models\User;
use Illuminate\Support\Collection;

class Tiket extends Transaksi
{
    protected $table = 'tiket';

    protected $casts = ['tenggat' => 'date'];

    public const JENIS = ['scan' => 'Scan dokumen', 'hubungi_camaba' => 'Hubungi camaba', 'hubungi_mahasiswa' => 'Hubungi mahasiswa', 'hubungi_alumni' => 'Hubungi alumni', 'telepon_keluar' => 'Telepon keluar', 'lainnya' => 'Lainnya'];

    public function kontak()
    {
        return $this->hasMany(Kontak::class, 'tiket_id');
    }

    /** @param  Collection<int, Kontak>|null  $kontak */
    public function versi(?Collection $kontak = null): string
    {
        $baris = $kontak?->sortBy('id')->map(fn (Kontak $orang): array => $orang->only('id', 'status', 'catatan'))->values()->all() ?? [];

        return hash('sha256', json_encode([
            $this->only('id', 'status', 'progres_selesai', 'progres_total', 'catatan_hasil', 'hasil_path'),
            $baris,
        ], JSON_THROW_ON_ERROR));
    }

    public function dapatDibatalkan(): bool
    {
        return $this->status === StatusTiket::Belum->value && ! $this->progres_selesai;
    }

    public function pemohon()
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
