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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date');
            $table->string('category'); // e.g., stationery, transport, refreshments, statutory_fees, other
            $table->decimal('amount', 15, 2); // High-precision currency tracking format
            $table->string('payment_method'); // cash, bank_wire, mpesa
            $table->string('reference_number')->nullable(); // e.g., M-Pesa transaction code or check id
            $table->text('description');
            $table->integer('recorded_by_user_id'); // Ties explicitly to the tracking administrative officer user id
            $table->string('attachment_path')->nullable(); // For keeping scanned physical print vouchers receipts files
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};

