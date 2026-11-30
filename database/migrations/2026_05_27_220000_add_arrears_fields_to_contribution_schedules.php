<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contribution_schedules', function (Blueprint $table) {

            if (!Schema::hasColumn('contribution_schedules', 'penalty')) {

                $table->decimal('penalty', 12, 2)
                    ->default(0);
            }

            if (!Schema::hasColumn('contribution_schedules', 'penalty_applied')) {

                $table->boolean('penalty_applied')
                    ->default(false);
            }

            if (!Schema::hasColumn('contribution_schedules', 'last_penalty_date')) {

                $table->date('last_penalty_date')
                    ->nullable();
            }

        });
    }

    public function down(): void
    {
        Schema::table('contribution_schedules', function (Blueprint $table) {

            $table->dropColumn([

                'penalty',
                'penalty_applied',
                'last_penalty_date'

            ]);

        });
    }
};
