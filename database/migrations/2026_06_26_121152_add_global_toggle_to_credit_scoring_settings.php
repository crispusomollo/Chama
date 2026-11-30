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
        Schema::table('credit_scoring_settings', function (Blueprint $table) {
            DB::table('settings')->updateOrInsert(
            ['key' => 'scoring_engine_status'],
            ['value' => 'enabled', 'created_at' => now(), 'updated_at' => now()]
        );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('credit_scoring_settings', function (Blueprint $table) {
            DB::table('settings')->where('key', 'scoring_engine_status')->delete();
        });
    }
};
