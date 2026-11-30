<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to build your clean Swahili Credit Module.
     */
    public function up(): void
    {
        // 1. THE DENI APPLICATIONS TABLE (Isolate from legacy 'loans' table)
        Schema::create('deni_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->decimal('amount_requested', 15, 2);
            $table->decimal('principal_disbursed', 15, 2)->default(0.00);
            $table->decimal('interest_accrued', 15, 2)->default(0.00);
            $table->decimal('total_payable', 15, 2)->default(0.00);
            $table->decimal('outstanding_balance', 15, 2)->default(0.00);
            $table->decimal('penalty_accumulated', 15, 2)->default(0.00);
            $table->integer('repayment_period_months')->default(1);
            $table->decimal('monthly_installment', 15, 2)->default(0.00);
            $table->string('approval_status')->default('pending'); // pending, approved, rejected
            $table->string('deni_status')->default('not_disbursed'); // not_disbursed, active, default_overdue, settled
            $table->date('application_date');
            $table->date('disbursed_at_date')->nullable();
            $table->date('maturity_date')->nullable();
            $table->integer('authorized_by_user_id')->nullable();
            $table->text('credit_officer_notes')->nullable();
            $table->timestamps();

            // Set up clean constraint indexes
            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('cascade');
        });

        // 2. THE MALIPO RECORDS TABLE (Isolate from legacy 'repayments' table)
        Schema::create('malipo_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deni_id'); // Dynamic link directly back to the new Deni model
            $table->decimal('amount_paid', 15, 2);
            $table->date('payment_date');
            $table->string('malipo_channel'); // mpesa, bank_wire, cash
            $table->string('transaction_reference_code')->unique();
            $table->text('particulars_notes')->nullable();
            $table->integer('received_by_user_id');
            $table->timestamps();

            // Set up clean constraint indexes
            $table->foreign('deni_id')->references('id')->on('deni_applications')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('malipo_records');
        Schema::dropIfExists('deni_applications');
    }
};

