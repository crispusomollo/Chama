<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_exit_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->unique()->constrained('borrowers');
            $table->date('exit_date');
            $table->decimal('total_shares_withdrawn', 12, 2);
            $table->decimal('total_insurance_withdrawn', 12, 2);
            $table->decimal('outstanding_loan_offset', 12, 2);
            $table->decimal('unpaid_penalties_offset', 12, 2);
            $table->decimal('net_cash_refunded', 12, 2);
            $table->string('payout_channel')->default('MPESA');
            $table->text('exit_reason_minutes');
            $table->foreignId('authorized_by_user_id')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_exit_settlements');
    }
};
