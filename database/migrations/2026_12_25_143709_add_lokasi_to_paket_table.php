<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket', function (Blueprint $table): void {
            $table->string('lokasi')->nullable();
            $table->string('diterima_sebagai', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('paket', fn (Blueprint $table) => $table->dropColumn(['lokasi', 'diterima_sebagai']));
    }
};
