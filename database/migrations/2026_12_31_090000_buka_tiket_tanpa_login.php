<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pegawai yang meminta bantuan tanpa masuk menulis sendiri nama, unit dan nomor WhatsApp-nya. */
    public function up(): void
    {
        Schema::table('tiket', function (Blueprint $table): void {
            $table->unsignedBigInteger('pemohon_id')->nullable()->change();
        });
        Schema::table('tiket', function (Blueprint $table): void {
            $table->string('nama_pemohon', 150)->nullable()->after('pemohon_id');
            $table->string('unit_pemohon', 200)->nullable()->after('nama_pemohon');
            $table->string('no_wa', 20)->nullable()->after('unit_pemohon');
        });
    }

    /** Pemohon dibiarkan boleh kosong agar tiket yang diajukan tanpa masuk tidak hilang. */
    public function down(): void
    {
        Schema::table('tiket', fn (Blueprint $table) => $table->dropColumn(['nama_pemohon', 'unit_pemohon', 'no_wa']));
    }
};
