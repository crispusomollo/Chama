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
        Schema::table('loan_reserves', function (Blueprint $table) {
            $table->string('transaction_code')->nullable()->after('type'); // Optional reference code
            $table->foreignId('user_id')->nullable()->after('repayment_id')->constrained('users')->onDelete('set null'); // Responsible officer tracking link
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_reserves', function (Blueprint $table) {
            //
        });
    }
};
