<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table): void {
            $table->boolean('tanya_kapasitas')->default(false);
        });
        Schema::table('surat_masuk', function (Blueprint $table): void {
            $table->string('kepada')->nullable();
            $table->string('pengantar')->nullable();
            $table->dateTime('diarsipkan_pada')->nullable()->index();
            $table->foreignId('diarsipkan_oleh')->nullable()->constrained('users');
        });
        Schema::table('laporan_kejadian', function (Blueprint $table): void {
            $table->boolean('ada_tamu')->nullable();
            $table->json('tamu')->nullable();
        });
        Schema::table('pos_jaga', function (Blueprint $table): void {
            $table->string('pin_hash')->nullable()->change();
        });
    }

    /** Kolom PIN dibiarkan boleh kosong agar pos yang belum memiliki PIN tidak hilang. */
    public function down(): void
    {
        Schema::table('laporan_kejadian', fn (Blueprint $table) => $table->dropColumn(['ada_tamu', 'tamu']));
        Schema::table('surat_masuk', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('diarsipkan_oleh');
            $table->dropIndex(['diarsipkan_pada']);
            $table->dropColumn(['kepada', 'pengantar', 'diarsipkan_pada']);
        });
        Schema::table('aset', fn (Blueprint $table) => $table->dropColumn('tanya_kapasitas'));
    }
};
