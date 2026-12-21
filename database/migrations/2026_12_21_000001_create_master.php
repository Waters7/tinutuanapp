<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kerja', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();
            $t->string('nama');
            $t->string('jenis');
            $t->timestamps();
        });
        Schema::create('prodi', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();
            $t->string('nama');
            $t->string('jurusan_kode')->index();
            $t->timestamps();
        });
        Schema::create('pegawai', function (Blueprint $t) {
            $t->id();
            $t->string('nip')->unique();
            $t->string('nama')->index();
            $t->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $t->string('jabatan')->nullable();
            $t->string('no_wa')->nullable();
            $t->boolean('is_security')->default(false);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
        Schema::create('mahasiswa_alumni', function (Blueprint $t) {
            $t->id();
            $t->string('nim')->unique();
            $t->string('nama');
            $t->string('prodi_kode')->nullable()->index();
            $t->unsignedSmallInteger('angkatan')->nullable();
            $t->string('status')->default('aktif')->index();
            $t->unsignedSmallInteger('tahun_lulus')->nullable();
            $t->string('nomor_ijazah')->nullable();
            $t->string('sumber_nomor_ijazah')->nullable();
            $t->string('tahap_ijazah')->nullable();
            $t->string('gelombang')->nullable();
            $t->string('no_wa')->nullable();
            $t->timestamps();
        });
        Schema::create('jenis_layanan', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();
            $t->string('nama');
            $t->string('awalan_antrian')->unique();
            $t->unsignedBigInteger('loket_id')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('loket', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->foreignId('jenis_layanan_id')->constrained('jenis_layanan');
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $t->foreignId('loket_id')->nullable()->constrained('loket')->nullOnDelete();
            $t->boolean('aktif')->default(true);
        });
        Schema::create('pos_jaga', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('pin_hash');
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
        Schema::create('perangkat', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('jenis')->index();
            $t->string('token_hash')->unique();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
        Schema::create('format_nomor', function (Blueprint $t) {
            $t->id();
            $t->string('jenis')->unique();
            $t->string('prefix');
            $t->string('format');
            $t->timestamps();
        });
        Schema::create('penomoran', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 100);
            $t->string('periode', 16);
            $t->unsignedBigInteger('nomor_terakhir')->default(0);
            $t->string('prefix');
            $t->string('format');
            $t->timestamps();
            $t->unique(['jenis', 'periode']);
        });
        Schema::create('notifikasi', function (Blueprint $t) {
            $t->id();
            $t->string('kanal');
            $t->string('tujuan');
            $t->text('isi');
            $t->string('status')->index();
            $t->nullableMorphs('terkait');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('pegawai_id');
            $t->dropConstrainedForeignId('loket_id');
            $t->dropColumn('aktif');
        });
        foreach (['notifikasi', 'penomoran', 'format_nomor', 'perangkat', 'pos_jaga', 'loket', 'jenis_layanan', 'mahasiswa_alumni', 'pegawai', 'prodi', 'unit_kerja'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
