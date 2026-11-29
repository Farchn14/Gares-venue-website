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
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_otp', 10)->nullable()->after('email_verified_at');
            $table->string('phone_otp', 10)->nullable()->after('email_otp');
            $table->timestamp('otp_expires_at')->nullable()->after('phone_otp');
            $table->timestamp('phone_verified_at')->nullable()->after('otp_expires_at');
        });

        Schema::table('booking', function (Blueprint $table) {
            $table->timestamp('reminder_h1_sent_at')->nullable()->after('scanned_at');
            $table->timestamp('reminder_session_sent_at')->nullable()->after('reminder_h1_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            $table->dropColumn(['reminder_h1_sent_at', 'reminder_session_sent_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_otp', 'phone_otp', 'otp_expires_at', 'phone_verified_at']);
        });
    }
};
