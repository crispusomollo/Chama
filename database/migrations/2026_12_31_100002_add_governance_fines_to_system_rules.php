<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('system_rules', 'meeting_lateness_fine')) {
                $table->decimal('meeting_lateness_fine', 10, 2)->default(100.00)->after('penalty_amount');
            }
            if (!Schema::hasColumn('system_rules', 'meeting_absence_fine')) {
                $table->decimal('meeting_absence_fine', 10, 2)->default(250.00)->after('meeting_lateness_fine');
            }
            if (!Schema::hasColumn('system_rules', 'meeting_quorum_percentage')) {
                $table->unsignedInteger('meeting_quorum_percentage')->default(50)->after('meeting_absence_fine');
            }
        });
    }

    public function down(): void
    {
        Schema::table('system_rules', function (Blueprint $table) {
            $table->dropColumn(['meeting_lateness_fine', 'meeting_absence_fine', 'meeting_quorum_percentage']);
        });
    }
};

