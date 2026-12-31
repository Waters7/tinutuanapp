<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Petugas security tidak memiliki NIP, sehingga daftarnya terpisah dari data pegawai. */
    public function up(): void
    {
        Schema::create('petugas_jaga', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pos_jaga_id')->constrained('pos_jaga');
            $table->string('nama', 100);
            $table->string('no_wa', 20)->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['pos_jaga_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petugas_jaga');
    }
};
