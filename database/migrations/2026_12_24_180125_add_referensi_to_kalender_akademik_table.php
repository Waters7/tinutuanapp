<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kalender_akademik', function (Blueprint $table): void {
            $table->unique(['sumber', 'ref_eksternal'], 'agenda_referensi_unik');
        });
    }

    public function down(): void
    {
        Schema::table('kalender_akademik', function (Blueprint $table): void {
            $table->dropUnique('agenda_referensi_unik');
        });
    }
};
