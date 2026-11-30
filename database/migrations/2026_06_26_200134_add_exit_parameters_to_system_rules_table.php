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
        Schema::table('system_rules', function (Blueprint $table) {
            // 🚀 ADDED: Dynamic parameter percentage for member exit liquidation calculations
            $table->decimal('exit_refund_percentage', 5, 2)->default(70.00)->after('max_repayment_months');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_rules', function (Blueprint $table) {
            $table->dropColumn('exit_refund_percentage');
        });
    }
};
