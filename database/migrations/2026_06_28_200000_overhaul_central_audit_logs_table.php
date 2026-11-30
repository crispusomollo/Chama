<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the old fragmented test tables safely
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('central_audit_logs');

        // Create the single centralized source of truth table
        Schema::create('central_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('log_category'); // Strict separation: 'financial' OR 'system'
            $table->unsignedBigInteger('user_id')->nullable()->index(); // Acting Officer ID
            $table->string('operator_name')->default('System Task Routine');
            $table->string('operator_email')->default('scheduler@chama.internal');
            $table->string('action_slug'); // e.g., 'member_registered', 'loan_disbursed', 'setting_altered'
            $table->string('auditable_type')->nullable(); // Target Model class reference path
            $table->unsignedBigInteger('auditable_id')->nullable(); // Target Row ID
            $table->text('description_memo'); // Clean, human-readable sentence logging the action
            $table->json('before_state')->nullable(); // JSON snap of data before change
            $table->json('after_state')->nullable();  // JSON snap of data after change
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_audit_logs');
    }
};

