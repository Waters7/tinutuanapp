<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Petugas security masuk dengan QR posnya dan nomor HP. Menaikkan versi QR membuat QR yang lama tidak berlaku. */
    public function up(): void
    {
        Schema::table('pos_jaga', function (Blueprint $table): void {
            $table->unsignedInteger('versi_qr')->default(1);
        });
        Schema::table('petugas_jaga', function (Blueprint $table): void {
            $table->timestamp('terakhir_masuk')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('petugas_jaga', fn (Blueprint $table) => $table->dropColumn('terakhir_masuk'));
        Schema::table('pos_jaga', fn (Blueprint $table) => $table->dropColumn('versi_qr'));
    }
};
