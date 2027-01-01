<?php

use App\Domain\Keamanan\DasborSecurity;
use App\Domain\Keamanan\KelolaCctv;
use App\Domain\Keamanan\KelolaJadwal;
use App\Domain\Keamanan\KelolaLaporan;
use App\Domain\Keamanan\KelolaPetugas;
use App\Domain\Keamanan\MasukSecurity;
use App\Domain\Keamanan\RekapSecurity;
use App\Domain\Legalisir\KelolaLegalisir;
use App\Domain\Paket\KelolaPaket;
use App\Domain\Surat\KelolaSurat;
use App\Domain\Tiket\KelolaTiket;
use Illuminate\Support\Facades\Route;

Route::prefix('security')->controller(MasukSecurity::class)->group(function () {
    Route::get('/', 'form')->name('security');
    Route::get('/pos/{pos}/{kunci}', 'pindai')->whereNumber('pos')->middleware('throttle:30,1,qr-pos')->name('security.pos');
    Route::middleware('throttle:masuk-security')->group(function () {
        Route::post('/', 'masuk')->name('security.masuk');
        Route::post('/sandi', 'sandi')->name('security.sandi');
    });
});

Route::get('/panel/security', DasborSecurity::class)->middleware(['auth', 'role:kepala_keamanan|super_admin|security'])->name('security.dasbor');

Route::middleware(['auth', 'role:kepala_keamanan|super_admin'])->prefix('panel/rekap-security')->controller(RekapSecurity::class)->group(function () {
    Route::get('/', 'index')->name('security.rekap');
    Route::get('/laporan.pdf', 'pdf')->name('security.rekap.pdf');
});

Route::controller(KelolaLaporan::class)->group(function () {
    Route::get('/lapor', 'form');
    Route::post('/lapor/pin', 'pin')->middleware('throttle:5,1,pin-pos')->name('lapor.pin');
    Route::post('/lapor', 'baru')->name('lapor.baru');
    Route::post('/lapor/keluar', 'keluar');
    Route::get('/panel/laporan-kejadian', 'index')->middleware(['auth', 'role:kepala_keamanan|super_admin|security|ketua_tim'])->name('lapor.panel');
    Route::middleware(['auth', 'role:kepala_keamanan|super_admin'])->prefix('panel/laporan-kejadian')->group(function () {
        Route::get('/{item}/berita-acara.pdf', 'pdf')->whereNumber('item')->name('lapor.pdf');
        Route::post('/{id}/tindak', 'tindak')->name('lapor.tindak');
        Route::post('/{item}/draf', 'draf')->name('lapor.draf');
        Route::post('/{id}/berita', 'berita')->whereNumber('id')->name('lapor.berita');
    });
});

Route::middleware(['auth', 'role:kepala_keamanan|super_admin|security|ketua_tim'])->prefix('panel/jadwal-jaga')->controller(KelolaJadwal::class)->group(function () {
    Route::get('/', 'index')->name('jaga.index');
    Route::get('/jadwal.pdf', 'pdf')->name('jaga.pdf');
    Route::get('/jadwal.xlsx', 'excel')->name('jaga.excel');
    Route::middleware('role:kepala_keamanan|super_admin')->group(function () {
        Route::post('/', 'simpan')->name('jaga.simpan');
        Route::post('/impor', 'impor')->name('jaga.impor');
        Route::post('/shift', 'shift')->name('jaga.shift');
    });
});

Route::middleware(['auth', 'role:kepala_keamanan|super_admin'])->prefix('panel/jadwal-jaga/petugas')->controller(KelolaPetugas::class)->group(function () {
    Route::get('/', 'index')->name('jaga.petugas');
    Route::post('/', 'simpan')->name('jaga.petugas.simpan');
    Route::get('/qr.pdf', 'qr')->name('jaga.qr');
    Route::post('/qr', 'gantiQr')->name('jaga.qr.ganti');
    Route::post('/akun', 'akun')->middleware(['role:super_admin', 'throttle:10,1,akun-petugas'])->name('jaga.petugas.akun');
});

Route::controller(KelolaCctv::class)->group(function () {
    Route::get('/cctv', 'form')->name('cctv.form');
    Route::post('/cctv', 'kirim')->middleware('throttle:cctv-publik')->name('cctv.kirim');
    Route::get('/cctv/cek', 'formCek')->name('cctv.cek');
    Route::post('/cctv/cek', 'cek')->middleware('throttle:10,1,cek-cctv');
    Route::middleware(['auth', 'role:ketua_tim|super_admin|security|kepala_keamanan'])->prefix('panel/cctv')->group(function () {
        Route::get('/', 'index')->name('cctv.panel');
        Route::post('/{id}/putuskan', 'putuskan')->whereNumber('id')->name('cctv.putuskan');
        Route::post('/{id}/serah', 'serah')->whereNumber('id')->middleware('role:security|kepala_keamanan|super_admin')->name('cctv.serah');
    });
});

Route::get('/terima-paket', [KelolaPaket::class, 'publik'])->name('paket.publik');
Route::post('/terima-paket', [KelolaPaket::class, 'baru'])->middleware('throttle:15,1,paket-publik')->name('paket.publik.baru');

Route::get('/legalisir/cek', [KelolaLegalisir::class, 'formCek'])->name('legalisir.cek');
Route::post('/legalisir/cek', [KelolaLegalisir::class, 'cek'])->middleware('throttle:10,1,cek-legalisir');

Route::controller(KelolaTiket::class)->group(function () {
    Route::get('/bantuan', 'publik')->name('bantuan');
    Route::post('/bantuan', 'baru')->middleware('throttle:bantuan-publik')->name('bantuan.baru');
    Route::get('/bantuan/contoh-kontak', 'contohKontak')->middleware('throttle:20,1,contoh-kontak')->name('bantuan.contoh-kontak');
    Route::get('/bantuan/cek', 'formCek')->name('bantuan.cek');
    Route::post('/bantuan/cek', 'cek')->middleware('throttle:10,1,cek-bantuan');
    Route::get('/bantuan/{tiket}/hasil', 'hasil')->whereNumber('tiket')->middleware('signed')->name('bantuan.hasil');
});

Route::middleware(['auth', 'role:super_admin|pegawai'])->group(function () {
    Route::get('/paket', [KelolaPaket::class, 'index']);
    Route::get('/tiket', [KelolaTiket::class, 'index'])->name('tiket.saya');
    Route::get('/tiket/contoh-kontak', [KelolaTiket::class, 'contohKontak'])->name('tiket.contoh-kontak');
    Route::get('/tiket/{id}/kontak', [KelolaTiket::class, 'panggilan'])->whereNumber('id')->name('tiket.kontak');
    Route::post('/tiket', [KelolaTiket::class, 'baru'])->name('tiket.baru');
    Route::post('/tiket/{id}/batal', [KelolaTiket::class, 'batal'])->whereNumber('id')->name('tiket.batal');
});

Route::middleware('auth')->prefix('panel')->group(function () {
    Route::middleware('role:super_admin|admin_layanan')->controller(KelolaLegalisir::class)->group(function () {
        Route::get('legalisir', 'index')->name('legalisir.index');
        Route::post('legalisir', 'baru')->name('legalisir.baru');
        Route::post('legalisir/{id}', 'tahap')->name('legalisir.tahap');
        Route::post('legalisir/{id}/koreksi', 'koreksi')->whereNumber('id')->name('legalisir.koreksi');
        Route::post('legalisir/{id}/batal', 'batal')->whereNumber('id')->name('legalisir.batal');
    });
    Route::middleware('role:super_admin|admin_layanan|resepsionis|security')->group(function () {
        Route::get('paket', [KelolaPaket::class, 'index'])->name('paket.panel');
        Route::get('terima-paket', [KelolaPaket::class, 'terima'])->name('paket.terima');
        Route::get('paket/{id}/ingatkan', [KelolaPaket::class, 'ingatkan'])->whereNumber('id')->name('paket.ingatkan');
        Route::post('paket', [KelolaPaket::class, 'baru'])->name('paket.baru');
        Route::post('paket/{id}', [KelolaPaket::class, 'serah'])->name('paket.serah');
        Route::post('paket/{id}/koreksi', [KelolaPaket::class, 'koreksi'])->whereNumber('id')->name('paket.koreksi');
    });
    Route::middleware('role:super_admin|admin_layanan|resepsionis')->group(function () {
        Route::get('surat', [KelolaSurat::class, 'index'])->name('surat.index');
        Route::post('surat/masuk', [KelolaSurat::class, 'baru'])->name('surat.masuk');
        Route::post('surat/keluar', [KelolaSurat::class, 'baru'])->name('surat.keluar');
        Route::post('surat/masuk/{id}/ubah', [KelolaSurat::class, 'ubah'])->whereNumber('id')->name('surat.masuk.ubah');
        Route::post('surat/keluar/{id}/ubah', [KelolaSurat::class, 'ubah'])->whereNumber('id')->name('surat.keluar.ubah');
        Route::get('surat/{surat}/tanda-terima.pdf', [KelolaSurat::class, 'tandaTerima'])->whereNumber('surat')->name('surat.tanda-terima');
        Route::post('surat/{surat}/arsip', [KelolaSurat::class, 'arsip'])->whereNumber('surat')->name('surat.arsip');
        Route::post('surat/{surat}/disposisi', [KelolaSurat::class, 'disposisi'])->name('surat.disposisi');
        Route::post('surat/{surat}/disposisi/{id}', [KelolaSurat::class, 'tahap'])->whereNumber('id')->name('surat.tahap');
    });
    Route::middleware('role:super_admin|admin_layanan')->controller(KelolaTiket::class)->group(function () {
        Route::get('tiket', 'index')->name('tiket.panel');
        Route::get('tiket/{id}/kontak', 'panggilan')->whereNumber('id')->name('tiket.panel.kontak');
        Route::post('tiket/{id}/ambil', 'ambil')->name('tiket.ambil');
        Route::post('tiket/{id}/alih', 'alih')->whereNumber('id')->name('tiket.alih');
        Route::post('tiket/{id}/progres', 'progres')->name('tiket.progres');
        Route::post('tiket/{id}/hapus', 'hapus')->whereNumber('id')->name('tiket.hapus');
    });
});
