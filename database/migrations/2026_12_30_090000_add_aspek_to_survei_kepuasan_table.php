<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kolom nilai tetap menyimpan kepuasan. Penilaian lama tidak memiliki tiga aspek ini. */
    public function up(): void
    {
        Schema::table('survei_kepuasan', function (Blueprint $table): void {
            $table->unsignedTinyInteger('keramahan')->nullable()->after('nilai');
            $table->unsignedTinyInteger('kebersihan')->nullable()->after('keramahan');
            $table->unsignedTinyInteger('informasi')->nullable()->after('kebersihan');
        });
    }

    public function down(): void
    {
        Schema::table('survei_kepuasan', function (Blueprint $table): void {
            $table->dropColumn(['keramahan', 'kebersihan', 'informasi']);
        });
    }
};
