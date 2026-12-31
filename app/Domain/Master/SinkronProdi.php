<?php

namespace App\Domain\Master;

use App\Domain\Integrasi\PanadaClient;
use App\Domain\Integrasi\Sambungan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SinkronProdi
{
    /** Kode jurusan bawaan mengikuti data awal TINUTUAN. */
    private const JURUSAN = [
        'Gizi' => 'GZ', 'Keperawatan' => 'KP', 'Kebidanan' => 'KB', 'Kesehatan Lingkungan' => 'KL',
        'Kesehatan Gigi' => 'KG', 'Farmasi' => 'FA', 'Teknologi Laboratorium Medis' => 'TLM',
    ];

    public function __construct(private PanadaClient $panada) {}

    /** Menambahkan prodi yang belum ada. Prodi yang sudah tercatat tidak diubah. */
    public function jalankan(): int
    {
        if (! $this->panada->tersedia()) {
            $this->gagal('PANADA belum terhubung. Tempel tokennya di Pengaturan bagian Integrasi.');
        }
        try {
            $respons = $this->panada->permintaan(3, 10)->get('/api/v1/prodi');
        } catch (ConnectionException) {
            $this->gagal('PANADA tidak dapat dihubungi.');
        }
        if (! $respons->successful()) {
            $this->gagal(Sambungan::alasan('PANADA', $respons));
        }
        $daftar = $respons->json('data');
        if (! is_array($daftar) || ! array_is_list($daftar)) {
            $this->gagal('Respons PANADA tidak valid.');
        }

        return DB::transaction(function () use ($daftar): int {
            $jumlah = 0;
            foreach ($daftar as $prodi) {
                $kode = is_array($prodi) ? PanadaClient::kodeProdi($prodi) : null;
                if (! $kode || blank($prodi['nama'] ?? null) || blank($prodi['jurusan'] ?? null)) {
                    $this->gagal('Ada prodi PANADA tanpa kode, nama atau jurusan. Tidak ada data yang diubah.');
                }
                $jumlah += DB::table('prodi')->insertOrIgnore([
                    'kode' => $kode,
                    'nama' => $prodi['nama'].(($prodi['kelas'] ?? null) === 'RPL' ? ' (RPL)' : ''),
                    'jurusan_kode' => $this->jurusan($prodi['jurusan']),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if ($jumlah) {
                audit('master.sinkron-prodi', ['jumlah' => $jumlah]);
            }

            return $jumlah;
        });
    }

    private function jurusan(string $nama): string
    {
        $unit = DB::table('unit_kerja')->where(['nama' => "Jurusan $nama", 'jenis' => 'jurusan'])->value('kode');
        if ($unit) {
            return $unit;
        }
        $kode = self::JURUSAN[$nama] ?? Str::upper(Str::slug($nama));
        DB::table('unit_kerja')->insertOrIgnore(['kode' => $kode, 'nama' => "Jurusan $nama", 'jenis' => 'jurusan', 'created_at' => now(), 'updated_at' => now()]);

        return $kode;
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['prodi' => $pesan]);
    }
}
