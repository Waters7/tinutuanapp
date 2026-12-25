<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('email');
            $table->string('pertanyaan_keamanan', 40)->nullable()->after('password');
            $table->string('jawaban_keamanan')->nullable()->after('pertanyaan_keamanan');
            $table->timestamp('sandi_diganti_pada')->nullable()->after('jawaban_keamanan');
            $table->string('foto_path')->nullable()->after('sandi_diganti_pada');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'pertanyaan_keamanan', 'jawaban_keamanan', 'sandi_diganti_pada', 'foto_path']);
        });
    }
};
