<?php

namespace App\Console;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RetensiFoto
{
    public function jalankan(): int
    {
        $batas = now('Asia/Makassar')->subYearNoOverflow()->utc();
        $jumlah = 0;
        // Tetap periksa transaksi yang telah dihapus secara logis.
        DB::table('kunjungan')->whereNotNull('foto_path')->where('waktu_masuk', '<=', $batas)
            ->select('id')->eachById(function ($baris) use (&$jumlah) {
                DB::transaction(function () use ($baris, &$jumlah) {
                    $kunjungan = DB::table('kunjungan')->where('id', $baris->id);
                    $path = $kunjungan->lockForUpdate()->value('foto_path');
                    if (! $path) {
                        return;
                    }
                    $this->hapus($path, 'kunjungan');
                    $jumlah += $kunjungan->update(['foto_path' => null, 'updated_at' => now()]);
                });
            });

        DB::table('foto_kejadian')->where('created_at', '<=', $batas)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('berita_acara')
                ->whereColumn('berita_acara.laporan_kejadian_id', 'foto_kejadian.laporan_kejadian_id'))
            ->eachById(function ($foto) use (&$jumlah) {
                DB::transaction(function () use ($foto, &$jumlah) {
                    $id = $foto->laporan_kejadian_id;
                    DB::table('laporan_kejadian')->where('id', $id)->lockForUpdate()->first();
                    if (DB::table('berita_acara')->where('laporan_kejadian_id', $id)->exists()) {
                        return;
                    }
                    $this->hapus($foto->path, 'keamanan');
                    $jumlah += DB::table('foto_kejadian')->where('id', $foto->id)->delete();
                });
            });

        return $jumlah;
    }

    private function hapus(string $path, string $folder): void
    {
        if (! str_starts_with($path, $folder.'/') || str_contains($path, '..') || str_contains($path, '\\')) {
            throw new RuntimeException('Lokasi berkas foto tidak valid.');
        }
        if (! Storage::disk('local')->delete($path)) {
            throw new RuntimeException('Gagal menghapus foto yang melewati masa retensi.');
        }
    }
}
