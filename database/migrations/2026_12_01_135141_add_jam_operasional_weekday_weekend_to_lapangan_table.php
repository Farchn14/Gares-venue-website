<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->time('jam_buka_weekday')->nullable()->after('jam_tutup');
            $table->time('jam_tutup_weekday')->nullable()->after('jam_buka_weekday');
            $table->time('jam_buka_weekend')->nullable()->after('jam_tutup_weekday');
            $table->time('jam_tutup_weekend')->nullable()->after('jam_buka_weekend');
        });

        DB::table('lapangan')->update([
            'jam_buka_weekday' => DB::raw('jam_buka'),
            'jam_tutup_weekday' => DB::raw('jam_tutup'),
            'jam_buka_weekend' => DB::raw('jam_buka'),
            'jam_tutup_weekend' => DB::raw('jam_tutup'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->dropColumn([
                'jam_buka_weekday',
                'jam_tutup_weekday',
                'jam_buka_weekend',
                'jam_tutup_weekend',
            ]);
        });
    }
};
