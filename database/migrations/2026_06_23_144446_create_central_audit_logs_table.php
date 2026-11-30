<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 🚀 SCRATCH BUILD: Independent central security ledger table scheme
        Schema::create('central_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable(); // Track responsible officer account
            $table->string('action');              // Action label code: e.g. borrower_create
            $table->string('entity_type');         // Target Model: e.g. App\Models\Loan
            $table->integer('entity_id')->default(0); 
            $table->text('description');           // Friendly descriptive summary
            $table->text('old_values')->nullable(); // Saved state baseline arrays
            $table->text('new_values')->nullable(); // Saved state modifications arrays
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_audit_logs');
    }
};

