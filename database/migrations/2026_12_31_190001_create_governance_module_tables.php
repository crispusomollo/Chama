<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
        public function up(): void
    {
        // 1. Add configurable attendance fines & quorum defaults to system_rules
        if (Schema::hasTable('system_rules')) {
            Schema::table('system_rules', function (Blueprint $table) {
                if (!Schema::hasColumn('system_rules', 'meeting_lateness_fine')) {
                    $table->decimal('meeting_lateness_fine', 10, 2)->default(100.00);
                }
                if (!Schema::hasColumn('system_rules', 'meeting_absence_fine')) {
                    $table->decimal('meeting_absence_fine', 10, 2)->default(250.00);
                }
                if (!Schema::hasColumn('system_rules', 'quorum_percentage')) {
                    $table->unsignedInteger('quorum_percentage')->default(50);
                }
            });
        }

        // 2. Core Meetings / Sittings Table
        if (!Schema::hasTable('meetings')) {
            Schema::create('meetings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('chama_id')->default(1)->index();
                $table->string('sitting_number')->nullable();
                $table->string('title');
                $table->string('meeting_type')->default('regular');
                $table->date('meeting_date');
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('location_type')->default('physical');
                $table->string('venue_or_link')->nullable();
                $table->unsignedInteger('quorum_required')->default(0);
                $table->boolean('quorum_met')->default(false);
                $table->string('status')->default('scheduled');
                $table->text('agenda')->nullable();
                $table->longText('minutes_body')->nullable();
                $table->text('matters_arising')->nullable();
                $table->unsignedBigInteger('chairperson_id')->nullable();
                $table->unsignedBigInteger('secretary_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('finalized_at')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('meetings', function (Blueprint $table) {
                if (!Schema::hasColumn('meetings', 'chama_id')) $table->unsignedBigInteger('chama_id')->default(1);
                if (!Schema::hasColumn('meetings', 'sitting_number')) $table->string('sitting_number')->nullable();
                if (!Schema::hasColumn('meetings', 'meeting_type')) $table->string('meeting_type')->default('regular');
                if (!Schema::hasColumn('meetings', 'start_time')) $table->time('start_time')->nullable();
                if (!Schema::hasColumn('meetings', 'end_time')) $table->time('end_time')->nullable();
                if (!Schema::hasColumn('meetings', 'location_type')) $table->string('location_type')->default('physical');
                if (!Schema::hasColumn('meetings', 'venue_or_link')) $table->string('venue_or_link')->nullable();
                if (!Schema::hasColumn('meetings', 'quorum_required')) $table->unsignedInteger('quorum_required')->default(0);
                if (!Schema::hasColumn('meetings', 'quorum_met')) $table->boolean('quorum_met')->default(false);
                if (!Schema::hasColumn('meetings', 'status')) $table->string('status')->default('scheduled');
                if (!Schema::hasColumn('meetings', 'agenda')) $table->text('agenda')->nullable();
                if (!Schema::hasColumn('meetings', 'minutes_body')) $table->longText('minutes_body')->nullable();
                if (!Schema::hasColumn('meetings', 'matters_arising')) $table->text('matters_arising')->nullable();
                if (!Schema::hasColumn('meetings', 'chairperson_id')) $table->unsignedBigInteger('chairperson_id')->nullable();
                if (!Schema::hasColumn('meetings', 'secretary_id')) $table->unsignedBigInteger('secretary_id')->nullable();
                if (!Schema::hasColumn('meetings', 'created_by')) $table->unsignedBigInteger('created_by')->nullable();
                if (!Schema::hasColumn('meetings', 'finalized_at')) $table->timestamp('finalized_at')->nullable();
            });
        }

        // 3. Roll Call & Unpaid Fine Obligations Table
        if (!Schema::hasTable('meeting_attendances')) {
            Schema::create('meeting_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
                $table->foreignId('borrower_id')->constrained('borrowers')->cascadeOnDelete();
                $table->string('status')->default('present');
                $table->time('arrival_time')->nullable();
                $table->string('apology_reason')->nullable();
                $table->decimal('fine_amount', 10, 2)->default(0.00);
                $table->decimal('fine_paid', 10, 2)->default(0.00);
                $table->string('fine_status')->default('none');
                $table->unsignedBigInteger('contribution_id')->nullable();
                $table->timestamps();
                $table->unique(['meeting_id', 'borrower_id']);
            });
        } else {
            Schema::table('meeting_attendances', function (Blueprint $table) {
                if (!Schema::hasColumn('meeting_attendances', 'borrower_id')) $table->unsignedBigInteger('borrower_id')->nullable();
                if (!Schema::hasColumn('meeting_attendances', 'status')) $table->string('status')->default('present');
                if (!Schema::hasColumn('meeting_attendances', 'arrival_time')) $table->time('arrival_time')->nullable();
                if (!Schema::hasColumn('meeting_attendances', 'apology_reason')) $table->string('apology_reason')->nullable();
                if (!Schema::hasColumn('meeting_attendances', 'fine_amount')) $table->decimal('fine_amount', 10, 2)->default(0.00);
                if (!Schema::hasColumn('meeting_attendances', 'fine_paid')) $table->decimal('fine_paid', 10, 2)->default(0.00);
                if (!Schema::hasColumn('meeting_attendances', 'fine_status')) $table->string('fine_status')->default('none');
                if (!Schema::hasColumn('meeting_attendances', 'contribution_id')) $table->unsignedBigInteger('contribution_id')->nullable();
            });
        }

        // 4. Resolutions & Voting Register
        if (!Schema::hasTable('meeting_resolutions')) {
            Schema::create('meeting_resolutions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
                $table->string('resolution_code')->nullable();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('category')->default('policy');
                $table->unsignedInteger('votes_for')->default(0);
                $table->unsignedInteger('votes_against')->default(0);
                $table->unsignedInteger('votes_abstain')->default(0);
                $table->string('outcome')->default('proposed');
                $table->unsignedBigInteger('proposed_by')->nullable();
                $table->unsignedBigInteger('seconded_by')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('meeting_resolutions', function (Blueprint $table) {
                if (!Schema::hasColumn('meeting_resolutions', 'resolution_code')) $table->string('resolution_code')->nullable();
                if (!Schema::hasColumn('meeting_resolutions', 'category')) $table->string('category')->default('policy');
                if (!Schema::hasColumn('meeting_resolutions', 'votes_for')) $table->unsignedInteger('votes_for')->default(0);
                if (!Schema::hasColumn('meeting_resolutions', 'votes_against')) $table->unsignedInteger('votes_against')->default(0);
                if (!Schema::hasColumn('meeting_resolutions', 'votes_abstain')) $table->unsignedInteger('votes_abstain')->default(0);
                if (!Schema::hasColumn('meeting_resolutions', 'outcome')) $table->string('outcome')->default('proposed');
                if (!Schema::hasColumn('meeting_resolutions', 'proposed_by')) $table->unsignedBigInteger('proposed_by')->nullable();
                if (!Schema::hasColumn('meeting_resolutions', 'seconded_by')) $table->unsignedBigInteger('seconded_by')->nullable();
            });
        }

        // 5. Action Items Tracker
        if (!Schema::hasTable('meeting_action_items')) {
            Schema::create('meeting_action_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
                $table->foreignId('assigned_to_borrower_id')->nullable()->constrained('borrowers')->nullOnDelete();
                $table->string('task_title');
                $table->text('notes')->nullable();
                $table->date('due_date')->nullable();
                $table->string('priority')->default('normal');
                $table->string('status')->default('pending');
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('meeting_action_items', function (Blueprint $table) {
                if (!Schema::hasColumn('meeting_action_items', 'assigned_to_borrower_id')) $table->unsignedBigInteger('assigned_to_borrower_id')->nullable();
                if (!Schema::hasColumn('meeting_action_items', 'priority')) $table->string('priority')->default('normal');
                if (!Schema::hasColumn('meeting_action_items', 'status')) $table->string('status')->default('pending');
                if (!Schema::hasColumn('meeting_action_items', 'completed_at')) $table->timestamp('completed_at')->nullable();
            });
        }
    }


    public function down(): void
    {
        Schema::dropIfExists('meeting_action_items');
        Schema::dropIfExists('meeting_resolutions');
        Schema::dropIfExists('meeting_attendances');
        Schema::dropIfExists('meetings');

        Schema::table('system_rules', function (Blueprint $table) {
            $columns = array_filter(
                ['meeting_lateness_fine', 'meeting_absence_fine', 'quorum_percentage'],
                fn($col) => Schema::hasColumn('system_rules', $col)
            );
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
