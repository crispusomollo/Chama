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
    Schema::create('welfare_claims', function (Blueprint $table) {
        $table->id();
        
        // 🔥 FIXED: Changed 'users' to 'borrowers' to match your Chama configuration setup
        $table->foreignId('member_id')->constrained('borrowers')->onDelete('cascade');
        
        $table->string('claim_type');
        $table->decimal('amount_requested', 15, 2);
        $table->decimal('amount_approved', 15, 2)->default(0.00);
        $table->string('status')->default('pending');
        $table->text('description')->nullable();
        $table->string('attachment_path')->nullable();
        
        // This can remain pointing to 'users' since your admin reviewer lives in the users table
        $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
        $table->timestamp('reviewed_at')->nullable();
        $table->text('rejection_reason')->nullable();
        
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('welfare_claims');
    }
};

