<?php

namespace App\Console;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CadangkanDatabase
{
    public function jalankan(array $db): string
    {
        if (($db['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Pencadangan otomatis membutuhkan koneksi MySQL.');
        }
        $disk = Storage::disk('local');
        $hari = today('Asia/Makassar');
        $nama = 'cadangan/tinutuan-'.$hari->toDateString().'.sql';
        $sementara = 'cadangan/'.Str::uuid();
        $konfigurasi = $sementara.'.cnf';
        $hasil = $sementara.'.part';

        // Kredensial tidak dimasukkan ke argumen proses maupun log keluaran.
        $opsi = "[client]\n";
        foreach (['user' => $db['username'], 'password' => $db['password'] ?? ''] as $k => $v) {
            $opsi .= $k.'="'.addcslashes((string) $v, "\\\"\n\r\t")."\"\n";
        }

        try {
            if (! $disk->put($konfigurasi, $opsi, 'private') || ! $disk->put($hasil, '', 'private')) {
                throw new RuntimeException('Folder cadangan privat tidak dapat ditulis.');
            }
            $perintah = [
                config('tinutuan.mysqldump_path', 'mysqldump'),
                '--defaults-extra-file='.$disk->path($konfigurasi),
                '--host='.$db['host'], '--port='.($db['port'] ?: 3306),
                '--single-transaction', '--quick', '--skip-lock-tables',
                '--no-tablespaces', '--set-gtid-purged=OFF',
                '--result-file='.$disk->path($hasil),
            ];
            if (! empty($db['unix_socket'])) {
                $perintah[] = '--socket='.$db['unix_socket'];
            }
            $perintah[] = $db['database'];
            Process::timeout(1800)->run($perintah)->throw();
            if (! $disk->size($hasil) || ! $disk->move($hasil, $nama)) {
                throw new RuntimeException('Cadangan gagal dibuat.');
            }
        } finally {
            $disk->delete([$konfigurasi, $hasil]);
        }

        // Putar cadangan setelah penyalinan sukses. Simpan hari ini dan 13 hari sebelumnya.
        $awal = $hari->copy()->subDays(13)->toDateString();
        foreach ($disk->files('cadangan') as $file) {
            if (preg_match('~^cadangan/tinutuan-(\d{4}-\d{2}-\d{2})\.sql$~D', $file, $cocok)
                && $cocok[1] < $awal && ! $disk->delete($file)) {
                throw new RuntimeException('Gagal membersihkan cadangan lama.');
            }
        }

        return $nama;
    }
}
