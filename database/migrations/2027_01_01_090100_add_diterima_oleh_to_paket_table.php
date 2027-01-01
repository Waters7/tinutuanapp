<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nama security atau resepsionis yang menerima paket dari kurir. */
    public function up(): void
    {
        Schema::table('paket', fn (Blueprint $table) => $table->string('diterima_oleh', 100)->nullable());
    }

    public function down(): void
    {
        Schema::table('paket', fn (Blueprint $table) => $table->dropColumn('diterima_oleh'));
    }
};
