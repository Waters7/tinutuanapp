<?php

use App\Domain\Integrasi\TautanWhatsapp;
use App\Http\Controllers\AksesController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PindaiQrController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'akses.beranda')->name('home');
Route::post('/qr/baca', PindaiQrController::class)->name('qr.baca')->middleware('throttle:20,1');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'akses.login')->name('login');
    Route::post('/login', [AksesController::class, 'masuk'])->middleware('throttle:8,1');
});
Route::post('/perangkat/{jenis}', [AksesController::class, 'perangkat'])->where('jenis', 'loket')->middleware('throttle:8,1');
Route::get('/berkas', [AksesController::class, 'berkas'])->middleware('signed')->name('berkas');
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AksesController::class, 'keluar'])->name('logout');
    Route::get('/wa/{key}', [TautanWhatsapp::class, 'buka'])->middleware('signed')->name('wa');
    Route::get('/panel', DasborController::class)->name('panel');
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/panel/pengaturan', [MasterController::class, 'index']);
        Route::post('/panel/pengaturan/{jenis}', [MasterController::class, 'simpan']);
        Route::get('/panel/contoh/{jenis}', [MasterController::class, 'contoh']);
    });
});

require __DIR__.'/kunjungan.php';
require __DIR__.'/layanan.php';
require __DIR__.'/aset.php';
