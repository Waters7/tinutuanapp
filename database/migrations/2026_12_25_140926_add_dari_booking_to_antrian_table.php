<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Antrian booking memakai urutan nomor sendiri, sehingga nomor 1 boleh ada di kedua urutan. */
    public function up(): void
    {
        Schema::table('antrian', function (Blueprint $table): void {
            $table->boolean('dari_booking')->default(false);
        });
        Schema::table('antrian', function (Blueprint $table): void {
            $table->unique(['tanggal', 'jenis_layanan_id', 'dari_booking', 'nomor'], 'antrian_nomor_unik');
            $table->dropUnique(['tanggal', 'jenis_layanan_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::table('antrian', function (Blueprint $table): void {
            $table->unique(['tanggal', 'jenis_layanan_id', 'nomor']);
            $table->dropUnique('antrian_nomor_unik');
        });
        Schema::table('antrian', function (Blueprint $table): void {
            $table->dropColumn('dari_booking');
        });
    }
};
