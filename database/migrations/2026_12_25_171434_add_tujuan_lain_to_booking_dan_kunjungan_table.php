<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tujuan yang diketik pengunjung, untuk nama, jabatan atau unit yang tidak ada di data pegawai.
     */
    public function up(): void
    {
        foreach (['booking', 'kunjungan'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->string('tujuan_lain', 150)->nullable()->after('pegawai_tujuan_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['booking', 'kunjungan'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->dropColumn('tujuan_lain');
            });
        }
    }
};
