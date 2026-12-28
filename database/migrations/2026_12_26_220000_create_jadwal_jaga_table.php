<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satu baris memuat jadwal satu petugas selama satu bulan. Karakter ke-n pada pola adalah kode shift tanggal n. */
    public function up(): void
    {
        Schema::create('jadwal_jaga', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pos_jaga_id')->constrained('pos_jaga');
            $table->char('bulan', 7);
            $table->string('nama', 100);
            $table->string('pola', 31);
            $table->unsignedSmallInteger('urutan');
            $table->timestamps();
            $table->index(['bulan', 'pos_jaga_id']);
        });
        Schema::create('shift_jaga', function (Blueprint $table): void {
            $table->char('kode', 1)->primary();
            $table->boolean('aktif');
            $table->char('mulai', 5);
            $table->char('selesai', 5);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_jaga');
        Schema::dropIfExists('jadwal_jaga');
    }
};
