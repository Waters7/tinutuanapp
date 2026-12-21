<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aset', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 30)->unique();
            $t->string('nama');
            $t->string('jenis')->index();
            $t->string('lokasi');
            $t->unsignedInteger('kapasitas')->nullable();
            $t->unsignedInteger('unit_jumlah')->default(1);
            $t->boolean('bisa_dipinjam')->default(true);
            $t->boolean('bisa_disewa')->default(false);
            $t->string('foto_path')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
        Schema::create('tarif_sewa', function (Blueprint $t) {
            $t->id();
            $t->foreignId('aset_id')->unique()->constrained('aset');
            $t->string('satuan');
            $t->unsignedBigInteger('harga');
            $t->string('dasar_penetapan');
            $t->timestamps();
        });
        Schema::create('penyetuju_aset', function (Blueprint $t) {
            $t->id();
            $t->string('jenis');
            $t->foreignId('user_id')->constrained();
            $t->timestamps();
            $t->unique(['jenis', 'user_id']);
        });
        Schema::create('peminjaman', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();
            $t->foreignId('aset_id')->constrained('aset');
            $t->string('jenis');
            $t->foreignId('pemohon_id')->nullable()->constrained('users');
            $t->string('pemohon');
            $t->string('instansi');
            $t->string('no_wa')->nullable();
            $t->string('akses_hash', 64)->unique();
            $t->dateTime('mulai')->index();
            $t->dateTime('selesai')->index();
            $t->string('keperluan');
            $t->unsignedInteger('jumlah_peserta');
            $t->string('surat_path')->nullable();
            $t->string('status')->index();
            $t->text('alasan')->nullable();
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['aset_id', 'mulai', 'selesai']);
        });
        Schema::create('pembayaran_sewa', function (Blueprint $t) {
            $t->id();
            $t->foreignId('peminjaman_id')->unique()->constrained('peminjaman');
            $t->unsignedBigInteger('jumlah');
            $t->string('kode_tagihan')->unique();
            $t->dateTime('jatuh_tempo')->index();
            $t->string('bukti_path')->nullable();
            $t->string('status')->index();
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('pengembalian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('peminjaman_id')->unique()->constrained('peminjaman');
            $t->string('kondisi');
            $t->text('catatan')->nullable();
            $t->unsignedInteger('km_akhir')->nullable();
            $t->string('foto_path')->nullable();
            $t->dateTime('dikembalikan_pada');
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('kalender_akademik', function (Blueprint $t) {
            $t->id();
            $t->string('judul');
            $t->string('jenis');
            $t->date('mulai')->index();
            $t->date('selesai')->index();
            $t->string('prodi_kode')->nullable();
            $t->boolean('memblokir_layanan')->default(false);
            $t->string('sumber')->default('manual');
            $t->string('ref_eksternal')->nullable();
            $t->string('warna')->default('#1F6B4A');
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['kalender_akademik', 'pengembalian', 'pembayaran_sewa', 'peminjaman', 'penyetuju_aset', 'tarif_sewa', 'aset'] as $nama) {
            Schema::dropIfExists($nama);
        }
    }
};
