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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('username', 60)->unique();
            $table->string('email', 120)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->string('password');
            $table->enum('role', ['penyewa', 'petugas', 'admin'])->default('penyewa');
            $table->string('gor_kode', 50)->nullable()->comment('Kode GOR yang dikelola khusus untuk role petugas');
            $table->rememberToken();
            $table->timestamps();

            $table->index('role', 'idx_users_role');
            $table->index('gor_kode', 'idx_users_gor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
