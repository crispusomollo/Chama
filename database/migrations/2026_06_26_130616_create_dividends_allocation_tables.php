<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Journal Log for a Dividend Payout Event
        Schema::create('dividend_payouts_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('financial_year'); 
            // 🚀 FIXED: Changed from 'numeric' to 'decimal' for high-precision currency records logs
            $table->decimal('total_profit_pool', 15, 2); 
            $table->decimal('total_group_shares_base', 15, 2); 
            $table->string('status')->default('completed'); 
            $table->text('board_resolution_minutes');
            $table->integer('authorized_by_user_id');
            $table->timestamps();
        });

        // 2. Individual Member Allocation Records Ledger
        Schema::create('dividend_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dividend_log_id');
            $table->unsignedBigInteger('borrower_id'); 
            // 🚀 FIXED: Swapped out legacy 'numeric' types here as well
            $table->decimal('member_shares_snapshot', 15, 2); 
            $table->decimal('ownership_percentage', 5, 2); // e.g. 99.99% maximum representation limit
            $table->decimal('payout_amount', 15, 2); 
            $table->string('payout_status')->default('paid'); 
            $table->timestamps();

            // Relational foreign key constraint setups remain identical
            $table->foreign('dividend_log_id')->references('id')->on('dividend_payouts_logs')->onDelete('cascade');
            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dividend_allocations');
        Schema::dropIfExists('dividend_payouts_logs');
    }
};

