<?php

use App\Domain\Master\Penomoran;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akses_cctv', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('instansi');
            $table->string('no_wa', 20);
            $table->string('lokasi');
            $table->string('titik');
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->string('bentuk');
            $table->text('keperluan');
            $table->string('surat_path')->nullable();
            $table->string('status')->default('diajukan')->index();
            $table->string('catatan_keputusan', 1000)->nullable();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $table->dateTime('diputuskan_pada')->nullable();
            $table->string('catatan_serah', 1000)->nullable();
            $table->foreignId('diserahkan_oleh')->nullable()->constrained('users');
            $table->dateTime('diserahkan_pada')->nullable();
        });
        if (DB::table('format_nomor')->exists()) {
            [$prefix, $format] = Penomoran::FORMAT['cctv'];
            DB::table('format_nomor')->insertOrIgnore(['jenis' => 'cctv', 'created_at' => now(), 'updated_at' => now()] + compact('prefix', 'format'));
        }
    }

    public function down(): void
    {
        DB::table('format_nomor')->where('jenis', 'cctv')->delete();
        Schema::dropIfExists('akses_cctv');
    }
};
