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
        Schema::table('settings', function (Blueprint $table) {
            DB::table('settings')->updateOrInsert(
            ['key' => 'scoring_first_time_borrower_score'],
            ['value' => '70', 'created_at' => now(), 'updated_at' => now()] // Out of 100 max points
        );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            DB::table('settings')->where('key', 'scoring_first_time_borrower_score')->delete();
        });
    }
};
