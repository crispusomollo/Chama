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
        // Safely drop the old fragmented schema blocks first
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('central_audit_logs');

        // Construct the single, unified source of truth table
        Schema::create('central_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('log_category')->index(); // 'financial' OR 'system'
            $table->unsignedBigInteger('user_id')->nullable()->index(); // Acting user reference
            $table->string('operator_name')->default('System Task Routine');
            $table->string('operator_email')->default('scheduler@chama.internal');
            $table->string('action_slug')->index(); // e.g., 'member_registered', 'loan_disbursed'
            $table->string('auditable_type')->nullable(); // Target Model class reference path
            $table->unsignedBigInteger('auditable_id')->nullable(); // Target Row ID
            $table->text('description_memo'); // Human-readable activity sentence
            $table->json('before_state')->nullable(); // State snapshot array before the mutation
            $table->json('after_state')->nullable();  // State snapshot array after the mutation
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('central_audit_logs');
    }
};

