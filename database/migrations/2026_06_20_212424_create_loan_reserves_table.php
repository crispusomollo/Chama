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
        Schema::create('loan_reserves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('repayment_id')->nullable()->constrained()->onDelete('set null');
            $table->string('type'); // injection, disbursement, interest_earned, penalty_earned
            $table->text('description');
            $table->decimal('debit', 15, 2)->default(0);  // Cash leaving the reserve (Disbursements)
            $table->decimal('credit', 15, 2)->default(0); // Cash entering the reserve (Interest, Fines)
            $table->decimal('balance', 15, 2);            // Running pool balance
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_reserves');
    }
};
