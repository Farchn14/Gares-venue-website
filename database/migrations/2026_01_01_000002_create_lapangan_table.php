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
        Schema::create('lapangan', function (Blueprint $table) {
            $table->id();
            $table->string('gor_kode', 50)->comment('Pengelompokan beberapa court dalam 1 GOR yang sama');
            $table->string('nama_gor', 120);
            $table->string('nama_court', 100);
            $table->foreignId('jenis_lapangan_id')->constrained('jenis_lapangan')->restrictOnDelete();
            $table->string('kota', 80);
            $table->text('alamat');
            $table->text('link_maps')->nullable();
            $table->string('foto_thumbnail', 255)->nullable()->comment('URL Cloudinary thumbnail GOR');
            $table->string('foto_court', 255)->nullable()->comment('URL Cloudinary foto spesifik court');
            $table->text('deskripsi')->nullable();
            $table->text('aturan_venue')->nullable();
            $table->json('fasilitas')->nullable()->comment('Daftar fasilitas default + custom');
            $table->enum('tipe_area', ['Indoor', 'Outdoor'])->default('Indoor');
            $table->string('jenis_lantai', 80)->nullable()->comment('Contoh: Karpet Vinyl, Parquet Kayu, Rumput Sintetis');
            $table->string('luas_court', 50)->nullable()->comment('Contoh: 18m x 36m');
            $table->time('jam_buka')->default('08:00:00');
            $table->time('jam_tutup')->default('22:00:00');
            $table->time('jam_mulai_lampu')->default('17:00:00');
            $table->integer('durasi_menit')->default(60);
            $table->enum('status', ['aktif', 'maintenance', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->index('gor_kode', 'idx_lapangan_gor');
            $table->index('kota', 'idx_lapangan_kota');
            $table->index('status', 'idx_lapangan_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lapangan');
    }
};
