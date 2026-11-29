<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->json('foto_gor_galeri')->nullable()->after('foto_thumbnail')->comment('Galeri foto GOR (min 3, maks 5)');
            $table->json('foto_court_galeri')->nullable()->after('foto_court')->comment('Galeri foto court spesifik (min 1, maks 3)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->dropColumn(['foto_gor_galeri', 'foto_court_galeri']);
        });
    }
};