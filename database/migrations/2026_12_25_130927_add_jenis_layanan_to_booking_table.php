<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Booking dapat ditujukan ke layanan terpadu atau ke seorang pegawai.
     */
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table): void {
            $table->unsignedBigInteger('pegawai_tujuan_id')->nullable()->change();
            $table->foreignId('jenis_layanan_id')->nullable()->constrained('jenis_layanan');
        });
    }

    /**
     * Kolom pegawai dibiarkan boleh kosong agar booking layanan yang sudah ada tidak hilang.
     */
    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('jenis_layanan_id');
        });
    }
};
