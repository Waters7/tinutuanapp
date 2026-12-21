<?php

use App\Console\CadangkanDatabase;
use App\Console\RetensiFoto;
use App\Domain\Aset\KelolaPinjaman;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tinutuan:retensi-foto', function (RetensiFoto $retensi) {
    $this->info($retensi->jalankan().' foto melewati masa retensi.');
})->purpose('Hapus foto berusia satu tahun kecuali lampiran berita acara');

Artisan::command('tinutuan:cadangkan', function (CadangkanDatabase $cadangan) {
    $this->info($cadangan->jalankan(DB::connection()->getConfig()));
})->purpose('Cadangkan MySQL ke penyimpanan privat dan simpan 14 hari terakhir');

Artisan::command('tinutuan:tagihan', function () {
    KelolaPinjaman::batalkanKedaluwarsa();
})->purpose('Batalkan sewa yang melewati batas pembayaran');

Schedule::command('tinutuan:tagihan')->hourly()->withoutOverlapping(60);
Schedule::command('tinutuan:retensi-foto')->dailyAt('00:15')->timezone('Asia/Makassar')->withoutOverlapping();
Schedule::command('tinutuan:cadangkan')->dailyAt('01:00')->timezone('Asia/Makassar')->withoutOverlapping();
