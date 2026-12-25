<?php

use App\Domain\Aset\PanelAset;
use App\Domain\Aset\Permohonan;
use App\Domain\Kalender\Kalender;
use Illuminate\Support\Facades\Route;

Route::get('/kalender', [Kalender::class, 'index'])->name('kalender');
Route::get('/kalender/akademik.ics', [Kalender::class, 'ical'])->name('kalender.akademik');
Route::get('/kalender/ruangan/{kode}.ics', [Kalender::class, 'ical'])->name('kalender.ruangan');
Route::get('/kalender/semester.pdf', [Kalender::class, 'semester'])->name('kalender.semester');
Route::middleware(['auth', 'role:admin_layanan|super_admin'])->group(function () {
    Route::get('/panel/kalender', [Kalender::class, 'kelola'])->name('kalender.kelola');
    Route::get('/panel/kalender/contoh', [Kalender::class, 'contoh'])->name('kalender.contoh');
    Route::post('/panel/kalender/sinkron/{sumber}', [Kalender::class, 'sinkron'])
        ->whereIn('sumber', ['panada', 'info_spmb'])->middleware('throttle:6,1,sinkron-agenda')->name('kalender.sinkron');
    Route::post('/panel/kalender/libur', [Kalender::class, 'libur'])->name('kalender.libur');
    Route::post('/panel/kalender', [Kalender::class, 'simpan'])->name('kalender.simpan');
});
Route::get('/sewa', [Permohonan::class, 'form']);
Route::post('/sewa', [Permohonan::class, 'ajukan'])->middleware('throttle:5,60,sewa');
Route::middleware(['auth', 'role:pegawai|super_admin'])->group(function () {
    Route::get('/pinjam', [Permohonan::class, 'form']);
    Route::post('/pinjam', [Permohonan::class, 'ajukan']);
});
Route::get('/permohonan/{kode}', [Permohonan::class, 'status']);
Route::post('/permohonan/{kode}/jadwal', [Permohonan::class, 'jadwal'])->middleware('throttle:10,1,jawab-jadwal')->name('permohonan.jadwal');
Route::post('/permohonan/{kode}/batal', [Permohonan::class, 'batal'])->middleware('throttle:10,1,batal-permohonan')->name('permohonan.batal');
Route::post('/permohonan/{kode}', [Permohonan::class, 'bukti'])->middleware('throttle:10,60,bukti-bayar');
Route::middleware(['auth', 'role:admin_umum|super_admin'])->group(function () {
    Route::get('/panel/aset', [PanelAset::class, 'master'])->name('aset.master');
    Route::post('/panel/aset', [PanelAset::class, 'simpan']);
});
Route::middleware(['auth', 'role:admin_umum|super_admin|keuangan|pejabat_penyetuju|unit_bisnis'])->group(function () {
    Route::get('/panel/peminjaman', [PanelAset::class, 'index']);
    Route::post('/panel/peminjaman/{id}', [PanelAset::class, 'proses']);
});
