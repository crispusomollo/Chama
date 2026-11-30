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
        Schema::create('retained_earnings_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable(); // Tracks source profile trace origin point if applicable
            $table->string('transaction_type'); // e.g., exit_shares_retention, exit_insurance_retention, manual_adjustment
            $table->string('reference_code'); // Unique trace reference code voucher
            $table->decimal('amount', 15, 2); // High-precision transactional cash volume mapping
            $table->text('description_particulars');
            $table->decimal('running_balance', 15, 2); // Cumulative capital balance vector tracking line
            $table->integer('logged_by_user_id');
            $table->timestamps();

            // Set up clean database cascade indexes references links
            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retained_earnings_ledger');
    }
};

