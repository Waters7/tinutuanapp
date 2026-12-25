<?php

use App\Domain\Integrasi\TautanWhatsapp;
use App\Http\Controllers\AksesController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\LupaSandiController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PindaiQrController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AksesController::class, 'beranda'])->name('home');
Route::post('/qr/baca', PindaiQrController::class)->name('qr.baca')->middleware('throttle:20,1,qr');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'akses.login')->name('login');
    Route::post('/login', [AksesController::class, 'masuk'])->middleware('throttle:8,1,masuk');
    Route::controller(LupaSandiController::class)->group(function () {
        Route::get('/lupa-sandi', 'form')->name('sandi.lupa');
        Route::post('/lupa-sandi', 'akun')->middleware('throttle:10,1,lupa-sandi')->name('sandi.akun');
        Route::post('/lupa-sandi/batal', 'batal')->name('sandi.batal');
        Route::post('/lupa-sandi/ganti', 'ganti')->middleware('throttle:5,1,pulihkan-sandi')->name('sandi.ganti');
    });
    Route::post('/login/lokal', [AksesController::class, 'masukLokal'])->name('login.lokal');
});
Route::post('/perangkat/kiosk', [AksesController::class, 'perangkat'])->middleware('throttle:8,1,perangkat')->name('perangkat.aktifkan');
Route::get('/berkas', [AksesController::class, 'berkas'])->middleware('signed')->name('berkas');
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AksesController::class, 'keluar'])->name('logout');
    Route::get('/wa/{key}', [TautanWhatsapp::class, 'buka'])->middleware('signed')->name('wa');
    Route::get('/panel', DasborController::class)->name('panel');
    Route::get('/panel/akun', [AkunController::class, 'index'])->name('akun');
    Route::post('/panel/akun/sandi', [AkunController::class, 'sandi'])->middleware('throttle:5,1,sandi')->name('akun.sandi');
    Route::post('/panel/akun/pertanyaan', [AkunController::class, 'pertanyaan'])->middleware('throttle:5,1,pertanyaan')->name('akun.pertanyaan');
    Route::post('/panel/akun/foto', [AkunController::class, 'foto'])->middleware('throttle:10,1,foto-akun')->name('akun.foto');
    Route::get('/panel/ringkasan-loket', [DasborController::class, 'loket'])
        ->middleware('role:admin_layanan|super_admin|petugas_loket|resepsionis|ketua_tim')->name('panel.loket');
    Route::post('/panel/panggil', [DasborController::class, 'panggil'])
        ->middleware('role:super_admin|petugas_loket')->name('panel.panggil');
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/panel/pengaturan', [MasterController::class, 'index']);
        Route::get('/panel/riwayat', RiwayatController::class)->name('riwayat');
        Route::post('/panel/pengaturan/{jenis}', [MasterController::class, 'simpan']);
        Route::get('/panel/contoh/{jenis}', [MasterController::class, 'contoh']);
    });
});

require __DIR__.'/kunjungan.php';
require __DIR__.'/layanan.php';
require __DIR__.'/aset.php';
