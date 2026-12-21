<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $transaksi = function (Blueprint $t) {
            $t->id();
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        };

        Schema::create('legalisir', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->string('nomor')->unique();
            $t->foreignId('mahasiswa_alumni_id')->constrained('mahasiswa_alumni');
            $t->string('jenis_dokumen');
            $t->unsignedSmallInteger('jumlah_lembar');
            $t->string('nomor_ijazah');
            $t->string('sumber_nomor_ijazah');
            $t->string('status')->default('diterima')->index();
            $t->foreignId('kunjungan_id')->nullable()->constrained('kunjungan');
            $t->string('diambil_oleh')->nullable();
            $t->dateTime('diambil_pada')->nullable();
        });
        Schema::create('paket', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->string('kode')->unique();
            $t->string('kurir');
            $t->string('resi')->index();
            $t->foreignId('pemilik_pegawai_id')->constrained('pegawai');
            $t->string('foto_path');
            $t->dateTime('tiba_pada')->index();
            $t->string('status')->default('belum_diambil')->index();
            $t->dateTime('wa_dikirim_pada')->nullable();
            $t->dateTime('wa_pengingat_terakhir')->nullable();
            $t->string('diambil_oleh')->nullable();
            $t->dateTime('diambil_pada')->nullable();
            $t->string('foto_serah_path')->nullable();
        });
        Schema::create('surat_masuk', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->string('nomor_agenda')->unique();
            $t->string('nomor_surat')->index();
            $t->string('asal');
            $t->string('perihal');
            $t->date('tanggal_surat')->index();
            $t->date('tanggal_terima')->index();
            $t->string('file_path')->nullable();
        });
        Schema::create('surat_keluar', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->string('nomor_surat')->unique();
            $t->string('kode_klasifikasi');
            $t->string('tujuan');
            $t->string('perihal');
            $t->string('penandatangan');
            $t->date('tanggal_surat')->index();
            $t->string('file_path')->nullable();
        });
        Schema::create('disposisi', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->foreignId('surat_masuk_id')->constrained('surat_masuk');
            $t->foreignId('ke_unit_id')->constrained('unit_kerja');
            $t->text('catatan');
            $t->string('status')->default('baru')->index();
        });
        Schema::create('laporan_kejadian', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->foreignId('pos_jaga_id')->constrained('pos_jaga');
            $t->string('nama_petugas');
            $t->string('kategori');
            $t->string('tingkat');
            $t->string('lokasi');
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->dateTime('waktu_kejadian')->index();
            $t->text('kronologi');
            $t->text('pihak_terlibat')->nullable();
            $t->string('status')->default('baru')->index();
            $t->string('ip_hash', 64);
        });
        Schema::create('foto_kejadian', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->foreignId('laporan_kejadian_id')->constrained('laporan_kejadian');
            $t->string('path');
        });
        Schema::create('berita_acara', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->foreignId('laporan_kejadian_id')->unique()->constrained('laporan_kejadian');
            $t->string('nomor')->unique();
            $t->text('isi');
            $t->string('file_pdf_path')->nullable();
        });
        Schema::create('tindak_lanjut', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->foreignId('laporan_kejadian_id')->constrained('laporan_kejadian');
            $t->text('catatan');
            $t->foreignId('oleh')->constrained('users');
        });
        Schema::create('tiket', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->string('kode')->unique();
            $t->string('jenis')->index();
            $t->foreignId('pemohon_id')->constrained('users');
            $t->text('rincian');
            $t->date('tenggat')->index();
            $t->boolean('mendesak')->default(false);
            $t->string('status')->default('belum')->index();
            $t->foreignId('petugas_id')->nullable()->constrained('users');
            $t->unsignedInteger('progres_selesai')->default(0);
            $t->unsignedInteger('progres_total')->default(0);
            $t->string('lampiran_path')->nullable();
            $t->string('hasil_path')->nullable();
            $t->text('catatan_hasil')->nullable();
        });
        Schema::create('tiket_kontak', function (Blueprint $t) use ($transaksi) {
            $transaksi($t);
            $t->foreignId('tiket_id')->constrained('tiket');
            $t->string('nama');
            $t->string('nim_atau_kode')->nullable();
            $t->string('no_wa');
            $t->string('status')->default('belum')->index();
            $t->string('catatan')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['tiket_kontak', 'tiket', 'tindak_lanjut', 'berita_acara', 'foto_kejadian', 'laporan_kejadian', 'disposisi', 'surat_keluar', 'surat_masuk', 'paket', 'legalisir'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
