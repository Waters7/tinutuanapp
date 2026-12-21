<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function transaksi(Blueprint $t): void
    {
        $t->id();
        $t->timestamps();
        $t->softDeletes();
        $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
    }

    public function up(): void
    {
        Schema::create('pengunjung', function (Blueprint $t) {
            $this->transaksi($t);
            $t->string('kategori')->index();
            $t->string('nama');
            foreach (['nim', 'kode_pendaftar', 'instansi', 'no_wa'] as $kolom) {
                $t->string($kolom)->nullable();
            }
        });
        Schema::create('booking', function (Blueprint $t) {
            $this->transaksi($t);
            $t->string('kode')->unique();
            $t->foreignId('pengunjung_id')->constrained('pengunjung');
            $t->foreignId('pegawai_tujuan_id')->constrained('pegawai');
            $t->string('keperluan');
            $t->dateTime('jadwal_usulan')->index();
            $t->dateTime('jadwal_final')->nullable()->index();
            $t->string('status')->default('menunggu')->index();
            $t->string('alasan')->nullable();
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users');
        });
        Schema::create('kunjungan', function (Blueprint $t) {
            $this->transaksi($t);
            $t->string('kode')->unique();
            $t->foreignId('pengunjung_id')->constrained('pengunjung');
            $t->foreignId('pegawai_tujuan_id')->nullable()->constrained('pegawai');
            $t->foreignId('booking_id')->nullable()->unique()->constrained('booking');
            $t->string('keperluan');
            $t->boolean('is_vip')->default(false);
            $t->string('foto_path')->nullable();
            $t->dateTime('waktu_masuk')->index();
            $t->dateTime('waktu_keluar')->nullable();
        });
        Schema::create('antrian', function (Blueprint $t) {
            $this->transaksi($t);
            $t->foreignId('kunjungan_id')->constrained('kunjungan');
            $t->foreignId('jenis_layanan_id')->constrained('jenis_layanan');
            $t->foreignId('loket_id')->constrained('loket');
            $t->date('tanggal')->index();
            $t->unsignedInteger('nomor');
            $t->string('kode_tampil');
            $t->string('status')->default('menunggu')->index();
            foreach (['dipanggil_pada', 'mulai_layan', 'selesai_pada'] as $kolom) {
                $t->dateTime($kolom)->nullable();
            }
            $t->unsignedInteger('jumlah_panggil')->default(0);
            $t->foreignId('pengganti_dari_id')->nullable()->unique()->constrained('antrian');
            $t->unique(['tanggal', 'jenis_layanan_id', 'nomor']);
            $t->unique(['tanggal', 'kode_tampil']);
        });
        Schema::create('survei_kepuasan', function (Blueprint $t) {
            $this->transaksi($t);
            $t->foreignId('kunjungan_id')->unique()->constrained('kunjungan');
            $t->unsignedTinyInteger('nilai');
            $t->string('komentar')->nullable();
        });
        Schema::create('suara_loket', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loket_id')->unique()->constrained('loket')->cascadeOnDelete();
            $t->decimal('kecepatan', 3, 2);
            $t->boolean('bel');
            $t->boolean('dua');
            $t->timestamps();
        });
        Schema::create('panggilan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('antrian_id')->constrained('antrian');
            $t->json('pesan');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['panggilan', 'suara_loket', 'survei_kepuasan', 'antrian', 'kunjungan', 'booking', 'pengunjung'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
