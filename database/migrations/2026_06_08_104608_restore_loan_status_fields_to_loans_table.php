<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {

            if (!Schema::hasColumn('loans', 'application_status')) {
                $table->string('application_status')
                    ->default('approved');
            }

            if (!Schema::hasColumn('loans', 'loan_status')) {
                $table->string('loan_status')
                    ->default('not_disbursed');
            }

        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {

            if (Schema::hasColumn('loans', 'application_status')) {
                $table->dropColumn('application_status');
            }

            if (Schema::hasColumn('loans', 'loan_status')) {
                $table->dropColumn('loan_status');
            }

        });
    }
};
