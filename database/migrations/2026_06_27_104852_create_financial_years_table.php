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
        Schema::create('financial_years_states', function (Blueprint $table) {
            $table->id();
            $table->integer('calendar_year')->unique(); // e.g., 2025, 2026
            $table->string('status')->default('open'); // open, locked_closed
            $table->date('closed_at_date')->nullable();
            $table->decimal('closed_shares_aggregate', 15, 2)->default(0.00); // Rollover snapshot metrics
            $table->decimal('closed_reserves_aggregate', 15, 2)->default(0.00);
            $table->text('audit_closure_notes')->nullable();
            $table->integer('closed_by_user_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_years_states');
    }
};

