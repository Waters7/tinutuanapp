<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Hasil pengambilan data terakhir dari tiap aplikasi yang tersambung. */
    public function up(): void
    {
        Schema::create('sambungan', function (Blueprint $table): void {
            $table->string('kode', 20)->primary();
            $table->boolean('berhasil');
            $table->string('catatan')->nullable();
            $table->dateTime('diperiksa_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sambungan');
    }
};
