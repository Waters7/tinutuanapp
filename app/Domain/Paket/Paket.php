<?php

namespace App\Domain\Paket;

use App\Domain\Layanan\Transaksi;
use Illuminate\Support\Facades\DB;

class Paket extends Transaksi
{
    public const LOKASI = ['Kampus Malalayang', 'Kampus Parigi 7', 'Kampus Perkamil'];

    public const PENERIMA = ['security' => 'Security', 'resepsionis' => 'Resepsionis'];

    protected $table = 'paket';

    protected $casts = ['tiba_pada' => 'datetime', 'diambil_pada' => 'datetime', 'wa_dikirim_pada' => 'datetime', 'wa_pengingat_terakhir' => 'datetime'];

    public function lewatTigaHari(): bool
    {
        return $this->status === StatusPaket::BelumDiambil->value && $this->tiba_pada->lt(now()->subDays(3));
    }

    /** Nomor yang diisi saat paket diterima, atau nomor dari data pegawai. */
    public function nomor(): ?string
    {
        return $this->no_hp ?? DB::table('pegawai')->where('id', $this->pemilik_pegawai_id)->value('no_wa');
    }

    public function waktuTiba(): string
    {
        return $this->tiba_pada->tz('Asia/Makassar')->translatedFormat('j F Y H.i').' WITA';
    }

    /** Misalnya "security Budi". Paket lama tidak mencatat nama petugasnya. */
    public function penerimaDariKurir(): string
    {
        return trim(strtolower(self::PENERIMA[$this->diterima_sebagai] ?? 'petugas').' '.$this->diterima_oleh);
    }

    /** @return array{nama: ?string, tiba: string, kode: string, lokasi: string} */
    public function isiPesan(): array
    {
        return ['nama' => $this->nama_penerima, 'tiba' => $this->waktuTiba(), 'kode' => $this->kode, 'lokasi' => $this->lokasi ?? 'Layanan Terpadu'];
    }
}
