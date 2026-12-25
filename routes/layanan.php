<?php

use App\Domain\Keamanan\KelolaLaporan;
use App\Domain\Legalisir\KelolaLegalisir;
use App\Domain\Paket\KelolaPaket;
use App\Domain\Surat\KelolaSurat;
use App\Domain\Tiket\KelolaTiket;
use Illuminate\Support\Facades\Route;

Route::controller(KelolaLaporan::class)->group(function () {
    Route::get('/lapor', 'form');
    Route::post('/lapor/pin', 'pin')->middleware('throttle:5,1,pin-pos')->name('lapor.pin');
    Route::post('/lapor', 'baru')->name('lapor.baru');
    Route::post('/lapor/keluar', 'keluar');
    Route::middleware(['auth', 'role:kepala_keamanan|super_admin'])->prefix('panel/laporan-kejadian')->group(function () {
        Route::get('/', 'index')->name('lapor.panel');
        Route::get('/{item}/berita-acara.pdf', 'pdf')->whereNumber('item')->name('lapor.pdf');
        Route::post('/{id}/tindak', 'tindak')->name('lapor.tindak');
        Route::post('/{item}/draf', 'draf')->name('lapor.draf');
    });
});

Route::middleware(['auth', 'role:super_admin|pegawai'])->group(function () {
    Route::get('/paket', [KelolaPaket::class, 'index']);
    Route::get('/tiket', [KelolaTiket::class, 'index'])->name('tiket.saya');
    Route::get('/tiket/contoh-kontak', [KelolaTiket::class, 'contohKontak'])->name('tiket.contoh-kontak');
    Route::get('/tiket/{id}/kontak', [KelolaTiket::class, 'panggilan'])->whereNumber('id')->name('tiket.kontak');
    Route::post('/tiket', [KelolaTiket::class, 'baru'])->name('tiket.baru');
});

Route::middleware('auth')->prefix('panel')->group(function () {
    Route::middleware('role:super_admin|admin_layanan|petugas_loket')->controller(KelolaLegalisir::class)->group(function () {
        Route::get('legalisir', 'index')->name('legalisir.index');
        Route::post('legalisir', 'baru')->name('legalisir.baru');
        Route::post('legalisir/{id}', 'tahap')->name('legalisir.tahap');
    });
    Route::middleware('role:super_admin|admin_layanan|resepsionis')->group(function () {
        Route::get('paket', [KelolaPaket::class, 'index'])->name('paket.panel');
        Route::get('paket/{id}/ingatkan', [KelolaPaket::class, 'ingatkan'])->whereNumber('id')->name('paket.ingatkan');
        Route::post('paket', [KelolaPaket::class, 'baru'])->name('paket.baru');
        Route::post('paket/{id}', [KelolaPaket::class, 'serah'])->name('paket.serah');
        Route::get('surat', [KelolaSurat::class, 'index'])->name('surat.index');
        Route::post('surat/masuk', [KelolaSurat::class, 'baru'])->name('surat.masuk');
        Route::post('surat/keluar', [KelolaSurat::class, 'baru'])->name('surat.keluar');
        Route::post('surat/{surat}/disposisi', [KelolaSurat::class, 'disposisi'])->name('surat.disposisi');
        Route::post('surat/{surat}/disposisi/{id}', [KelolaSurat::class, 'tahap'])->whereNumber('id')->name('surat.tahap');
    });
    Route::middleware('role:super_admin|admin_layanan')->controller(KelolaTiket::class)->group(function () {
        Route::get('tiket', 'index')->name('tiket.panel');
        Route::get('tiket/{id}/kontak', 'panggilan')->whereNumber('id')->name('tiket.panel.kontak');
        Route::post('tiket/{id}/ambil', 'ambil')->name('tiket.ambil');
        Route::post('tiket/{id}/progres', 'progres')->name('tiket.progres');
    });
});
