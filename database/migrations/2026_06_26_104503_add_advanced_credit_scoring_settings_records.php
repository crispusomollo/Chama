<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 🚀 Systematic injection of all variables into your unique settings keys
        $settings = [
            // Base Weights (Must equal 100% total)
            ['key' => 'scoring_weight_contributions', 'value' => '30'], // 30% weight for savings consistency
            ['key' => 'scoring_weight_repayments', 'value' => '50'],   // 50% weight for repayment track records
            ['key' => 'scoring_weight_membership_age', 'value' => '20'], // 20% weight for enrollment loyalty

            // Probation & Guardrails Parameters
            ['key' => 'scoring_min_contributions_threshold', 'value' => '3'], // Must have at least 3 contributions to borrow
            ['key' => 'scoring_defaulter_kill_switch_months', 'value' => '3'], // Hard-lock account if overdue exceeds 3 months

            // Contributions Consistency Matrix Parameters
            ['key' => 'scoring_contribution_lookback_months', 'value' => '12'], // Analyze past 12 months for consistency

            // Repayment History Increments / Deductions
            ['key' => 'scoring_baseline_score', 'value' => '65'],
            ['key' => 'scoring_completed_loan_reward', 'value' => '15'], // Points added for every successfully closed loan
            ['key' => 'scoring_overdue_loan_penalty', 'value' => '20'],  // Points deducted for every active overdue loan

            // Membership Age Loyalty Benchmarks
            ['key' => 'scoring_membership_age_reward_per_month', 'value' => '2'], // Points awarded per month of membership
            ['key' => 'scoring_membership_age_max_reward', 'value' => '20'],     // Maximum point cap for age loyalty
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        // Keep intact for rollbacks
        DB::table('settings')->where('key', 'like', 'scoring_%')->delete();
    }
};

