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
        Schema::create('tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->enum('jenis_hari', ['weekday', 'weekend']);
            $table->enum('jenis_waktu', ['siang', 'malam'])->comment('malam = mulai dari jam_mulai_lampu');
            $table->decimal('harga', 12, 2);
            $table->timestamps();

            $table->unique(['lapangan_id', 'jenis_hari', 'jenis_waktu'], 'uq_tarif_slot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarif');
    }
};
