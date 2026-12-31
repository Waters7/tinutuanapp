<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Token aplikasi lain yang ditempel di halaman Integrasi. Isinya selalu terenkripsi. */
    public function up(): void
    {
        Schema::create('token_sambungan', function (Blueprint $table): void {
            $table->string('kode', 20)->primary();
            $table->text('token');
            $table->foreignId('disimpan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disimpan_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_sambungan');
    }
};
