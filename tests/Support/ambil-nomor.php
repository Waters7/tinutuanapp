<?php

use App\Domain\Master\Penomoran;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;

require dirname(__DIR__, 2).'/vendor/autoload.php';

[, $berkas, $jumlahProses, $perProses] = $argv;
if (! is_file($berkas) || realpath(dirname($berkas)) !== realpath(sys_get_temp_dir())) {
    throw new RuntimeException('Database pengujian harus berada di direktori sementara.');
}

// Jalankan service asli tanpa memuat koneksi aplikasi atau konfigurasi .env.
$container = new Container;
$manager = new Manager($container);
$manager->addConnection(['driver' => 'sqlite', 'database' => $berkas, 'busy_timeout' => 15000]);
Facade::setFacadeApplication($container);
DB::swap($manager->getDatabaseManager());
Carbon::setTestNow(Carbon::parse('2026-12-21 01:00:00', 'UTC'));

// Jangan mulai mengambil nomor sebelum seluruh koneksi siap.
DB::table('peserta')->insert(['pid' => getmypid()]);
$batas = microtime(true) + 20;
while (DB::table('peserta')->count() < (int) $jumlahProses) {
    if (microtime(true) > $batas) {
        throw new RuntimeException('Proses penomoran lain belum siap.');
    }
    usleep(1000);
}

$service = new Penomoran;
$hasil = [];
for ($i = 0; $i < (int) $perProses; $i++) {
    $hasil[] = $service->buat('antrian', 'L');
}
echo json_encode($hasil, JSON_THROW_ON_ERROR);
