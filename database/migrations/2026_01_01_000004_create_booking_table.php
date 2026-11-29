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
        Schema::create('booking', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 40)->unique();
            $table->string('kode_e_ticket', 60)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('Penyewa terdaftar, NULL jika booking offline oleh petugas');
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete()->comment('Petugas yang input offline atau scan tiket');
            $table->foreignId('lapangan_id')->constrained('lapangan')->restrictOnDelete();
            $table->enum('tipe_booking', ['online', 'offline'])->default('online');
            $table->string('nama_pemesan', 100);
            $table->string('email_pemesan', 120)->nullable();
            $table->string('no_hp_pemesan', 25)->nullable();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->decimal('total_harga', 12, 2);
            $table->string('metode_pembayaran', 50)->nullable();
            $table->enum('status_bayar', ['keranjang', 'belum_bayar', 'lunas', 'refund'])->default('keranjang');
            $table->enum('status_booking', ['draft', 'menunggu', 'terkonfirmasi', 'selesai', 'dibatalkan', 'hangus'])->default('draft');
            $table->timestamp('batas_reject_at')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('ulasan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['lapangan_id', 'tanggal', 'jam_mulai', 'jam_selesai'], 'idx_booking_jadwal');
            $table->index(['status_booking', 'status_bayar'], 'idx_booking_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking');
    }
};
