<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Sittings / Meetings Register
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chama_id')->default(1)->index();
            $table->string('sitting_number')->nullable(); // e.g., SIT-2026-01
            $table->string('title');
            $table->string('meeting_type')->default('regular'); // regular, special, agm, emergency
            $table->date('meeting_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('venue')->nullable(); // Physical location or Zoom/Meet URL
            $table->text('agenda')->nullable();
            $table->longText('minutes_body')->nullable();
            $table->unsignedInteger('quorum_required')->default(50); // % threshold
            $table->boolean('quorum_met')->default(false);
            $table->string('status')->default('scheduled'); // scheduled, in_progress, finalized, cancelled
            $table->boolean('fines_assessed')->default(false);
            $table->decimal('sitting_expense_amount', 12, 2)->default(0);
            $table->unsignedBigInteger('expense_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('finalized_by')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        // 2. Roll Call & Unpaid Fine Obligations
        Schema::create('meeting_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->foreignId('borrower_id')->constrained('borrowers')->cascadeOnDelete();
            $table->string('status')->default('present'); // present, late, excused, absent
            $table->time('arrival_time')->nullable();
            $table->string('apology_reason')->nullable();
            $table->decimal('fine_assessed', 12, 2)->default(0);
            $table->decimal('fine_paid', 12, 2)->default(0);
            $table->string('fine_status')->default('none'); // none, unpaid, paid, waived
            $table->unsignedBigInteger('contribution_id')->nullable(); // Linked when settled
            $table->timestamp('fine_paid_at')->nullable();
            $table->timestamps();

            $table->unique(['meeting_id', 'borrower_id']);
        });

        // 3. Formal Resolutions & Voting Log
        Schema::create('meeting_resolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->string('resolution_code')->nullable(); // e.g., RES-2026-001
            $table->string('title');
            $table->text('description');
            $table->string('category')->default('policy'); // policy, financial, loan_ratification, investment, welfare, other
            $table->unsignedInteger('votes_for')->default(0);
            $table->unsignedInteger('votes_against')->default(0);
            $table->unsignedInteger('votes_abstain')->default(0);
            $table->string('outcome')->default('passed'); // passed, rejected, deferred
            $table->unsignedBigInteger('proposed_by_borrower_id')->nullable();
            $table->unsignedBigInteger('seconded_by_borrower_id')->nullable();
            $table->timestamps();
        });

        // 4. Action Items & Follow-up Tracker
        Schema::create('meeting_action_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->foreignId('assigned_to_borrower_id')->nullable()->constrained('borrowers')->nullOnDelete();
            $table->string('task_title');
            $table->text('task_details')->nullable();
            $table->date('due_date')->nullable();
            $table->string('priority')->default('medium'); // low, medium, high
            $table->string('status')->default('pending'); // pending, in_progress, completed, overdue
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_action_items');
        Schema::dropIfExists('meeting_resolutions');
        Schema::dropIfExists('meeting_attendances');
        Schema::dropIfExists('meetings');
    }
};

