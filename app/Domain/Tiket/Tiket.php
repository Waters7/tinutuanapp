<?php

namespace App\Domain\Tiket;

use App\Domain\Layanan\Transaksi;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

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

    public function namaPemohon(): string
    {
        return (string) ($this->pemohon?->name ?? $this->nama_pemohon);
    }

    public function unitPemohon(): ?string
    {
        return $this->unit_pemohon ?? $this->pemohon?->pegawai?->unitKerja?->nama ?? $this->pemohon?->pegawai?->jabatan;
    }

    public function nomorPemohon(): ?string
    {
        return $this->no_wa ?? $this->pemohon?->pegawai?->no_wa;
    }

    public function satuan(): string
    {
        return $this->jenis === 'scan' ? 'lembar' : (str_starts_with($this->jenis, 'hubungi_') ? 'kontak' : 'pekerjaan');
    }

    /**
     * Keadaan tiket bagi pemohon tanpa akun. Isi permintaan dan hasilnya tidak disertakan.
     *
     * @return array{kode: string, jenis: string, status: string, selesai: int, total: int, satuan: string, tenggat: string}
     */
    public function ringkas(): array
    {
        return [
            'kode' => $this->kode, 'jenis' => $this->jenis, 'status' => $this->status, 'selesai' => (int) $this->progres_selesai, 'total' => (int) $this->progres_total,
            'satuan' => $this->satuan(), 'tenggat' => $this->tenggat->locale('id')->translatedFormat('l, j F Y'),
        ];
    }

    /** Tautan yang dikirim petugas ke WhatsApp pemohon tanpa akun. */
    public function tautanHasil(?string $unduh = null): string
    {
        return URL::temporarySignedRoute('bantuan.hasil', now()->addDays(7), array_filter(['tiket' => $this->id, 'unduh' => $unduh]));
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
