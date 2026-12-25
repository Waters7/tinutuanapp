<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baris hanya ada setelah jam diubah di Pengaturan. Sebelum itu berlaku JamOperasional::BAWAAN.
     */
    public function up(): void
    {
        Schema::create('jam_operasional', function (Blueprint $table): void {
            $table->unsignedTinyInteger('hari')->primary();
            $table->boolean('aktif');
            $table->string('buka', 5);
            $table->string('tutup', 5);
            $table->string('istirahat_mulai', 5)->nullable();
            $table->string('istirahat_selesai', 5)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jam_operasional');
    }
};
