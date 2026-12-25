<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paket cukup dicatat dengan nama dan nomor HP penerima. Kurir, resi dan pegawai menjadi opsional.
     */
    public function up(): void
    {
        Schema::table('paket', function (Blueprint $table): void {
            $table->string('nama_penerima')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('kurir')->nullable()->change();
            $table->string('resi')->nullable()->change();
            $table->unsignedBigInteger('pemilik_pegawai_id')->nullable()->change();
        });
        DB::table('paket')->update([
            'nama_penerima' => DB::raw('(select nama from pegawai where pegawai.id = paket.pemilik_pegawai_id)'),
        ]);
    }

    /**
     * Kolom kurir, resi dan pegawai dibiarkan boleh kosong agar paket yang sudah tercatat tidak hilang.
     */
    public function down(): void
    {
        Schema::table('paket', function (Blueprint $table): void {
            $table->dropColumn(['nama_penerima', 'no_hp']);
        });
    }
};
