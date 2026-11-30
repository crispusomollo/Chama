<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_exit_settlements', function (Blueprint $table) {
            // Tracks automated disbursements references (M-Pesa reference or Bank transaction code)
            $table->string('transaction_code')->nullable()->after('payout_channel');
        });
    }

    public function down(): void
    {
        Schema::table('member_exit_settlements', function (Blueprint $table) {
            $table->dropColumn('transaction_code');
        });
    }
};

