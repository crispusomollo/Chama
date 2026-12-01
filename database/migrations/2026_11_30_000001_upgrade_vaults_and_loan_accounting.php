<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_reserves', function (Blueprint $table) {
            if (!Schema::hasColumn('loan_reserves', 'vault')) {
                $table->string('vault')->default('loan_reserve')->after('id');
            }
            if (!Schema::hasColumn('loan_reserves', 'principal_component')) {
                $table->decimal('principal_component', 12, 2)->default(0)->after('credit');
                $table->decimal('interest_component', 12, 2)->default(0)->after('principal_component');
                $table->decimal('fines_component', 12, 2)->default(0)->after('interest_component');
            }
        });

        DB::table('loan_reserves')
            ->whereIn('type', ['contribution_deposit', 'drawdown'])
            ->update(['vault' => 'central_vault']);

        Schema::table('loans', function (Blueprint $table) {
            if (!Schema::hasColumn('loans', 'net_disbursed_amount')) {
                $table->decimal('net_disbursed_amount', 12, 2)->nullable()->after('approved_amount');
                $table->integer('penalty_months_applied')->default(0)->after('penalty_applied');
                $table->decimal('penalties_paid', 12, 2)->default(0)->after('penalty_amount');
                $table->decimal('interest_paid', 12, 2)->default(0)->after('interest_amount');
            }
        });

        DB::statement('UPDATE loans SET net_disbursed_amount = COALESCE(approved_amount, amount) WHERE net_disbursed_amount IS NULL');

        Schema::table('repayments', function (Blueprint $table) {
            if (!Schema::hasColumn('repayments', 'principal_paid')) {
                $table->decimal('principal_paid', 12, 2)->default(0)->after('amount');
                $table->decimal('interest_paid', 12, 2)->default(0)->after('principal_paid');
                $table->decimal('fines_paid', 12, 2)->default(0)->after('interest_paid');
            }
        });

        Schema::table('system_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('system_rules', 'overdue_penalty_rate')) {
                $table->decimal('overdue_penalty_rate', 5, 2)->default(8.00)->after('penalty_amount');
            }
        });

        DB::table('system_rules')->where('active', 1)->update([
            'max_repayment_months' => 1,
            'interest_rate'        => 8.00,
            'overdue_penalty_rate' => 8.00,
        ]);
    }

    public function down(): void
    {
        Schema::table('loan_reserves', fn (Blueprint $t) => $t->dropColumn(['vault', 'principal_component', 'interest_component', 'fines_component']));
        Schema::table('loans', fn (Blueprint $t) => $t->dropColumn(['net_disbursed_amount', 'penalty_months_applied', 'penalties_paid', 'interest_paid']));
        Schema::table('repayments', fn (Blueprint $t) => $t->dropColumn(['principal_paid', 'interest_paid', 'fines_paid']));
        Schema::table('system_rules', fn (Blueprint $t) => $t->dropColumn(['overdue_penalty_rate']));
    }
};

