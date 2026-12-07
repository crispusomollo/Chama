<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_rules', function (Blueprint $table) {
            $table->decimal('registration_fee', 12, 2)
                  ->default(1000.00)
                  ->after('monthly_contribution');
        });
    }

    public function down(): void
    {
        Schema::table('system_rules', function (Blueprint $table) {
            $table->dropColumn('registration_fee');
        });
    }
};
