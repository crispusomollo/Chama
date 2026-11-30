<?php

namespace App\Observers;

use App\Models\Contribution;
use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use App\Models\ContributionSchedule;
use App\Services\RuleService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ContributionObserver
{
    public function created(Contribution $contribution): void
    {
        $user = Auth::user();
        $memberName = $contribution->borrower 
            ? $contribution->borrower->firstname . ' ' . $contribution->borrower->lastname 
            : 'Chama Member';

        DB::transaction(function () use ($contribution, $user, $memberName) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => Auth::id() ?? 1,
                'log_category'     => 'financial',
                'action_slug'      => 'contribution_logged',
                'auditable_type'   => 'App\Models\Contribution',
                'auditable_id'     => $contribution->id,
                'description_memo' => "Recorded a KES " . number_format($contribution->amount, 2) . " [" . strtoupper($contribution->type) . "] contribution payment. Ref: [" . ($contribution->transaction_code ?? 'N/A') . "] for " . $memberName,
                'operator_name'    => $user ? $user->name : 'System Automated Service',
                'operator_email'   => $user ? $user->email : 'automatic@chama.test',
                'before_state'     => null,
                'after_state'      => json_encode($contribution->only(['amount', 'type', 'transaction_code'])),
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            if ($contribution->type === 'monthly') {
                if ($contribution->shares_amount > 0) {
                    $lastShare = ShareLedger::where('borrower_id', $contribution->borrower_id)->orderBy('id', 'desc')->lockForUpdate()->first();
                    ShareLedger::create([
                        'borrower_id'      => $contribution->borrower_id,
                        'contribution_id'  => $contribution->id,
                        'transaction_date' => $contribution->contribution_date,
                        'description'      => "Monthly shares allocation faction. Receipt: #" . $contribution->receipt_no,
                        'debit'            => 0,
                        'credit'           => $contribution->shares_amount,
                        'balance'          => round(($lastShare ? $lastShare->balance : 0) + $contribution->shares_amount, 2),
                    ]);
                }

                if ($contribution->insurance_amount > 0) {
                    $lastIns = InsuranceLedger::where('borrower_id', $contribution->borrower_id)->orderBy('id', 'desc')->lockForUpdate()->first();
                    InsuranceLedger::create([
                        'borrower_id'      => $contribution->borrower_id,
                        'contribution_id'  => $contribution->id,
                        'transaction_date' => $contribution->contribution_date,
                        'description'      => "Welfare pool insurance asset fraction. Receipt: #" . $contribution->receipt_no,
                        'debit'            => 0,
                        'credit'           => $contribution->insurance_amount,
                        'balance'          => round(($lastIns ? $lastIns->balance : 0) + $contribution->insurance_amount, 2),
                    ]);
                }
            }
        });
    }

    public function updating(Contribution $contribution): void
    {
        if ($contribution->isDirty('amount') || $contribution->isDirty('type')) {
            $user = Auth::user();
            $keyId = $contribution->id;

            $oldProfile = [
                'amount' => $contribution->getOriginal('amount'),
                'type'   => $contribution->getOriginal('type'),
                'shares_amount' => $contribution->getOriginal('shares_amount'),
                'insurance_amount' => $contribution->getOriginal('insurance_amount'),
            ];

            if ($contribution->type === 'monthly') {
                $rule = RuleService::ruleForContributionDate($contribution->contribution_date);
                if ($rule) {
                    $totalRule = $rule->monthly_contribution;
                    $contribution->shares_amount = round($contribution->amount * ($rule->shares_allocation / $totalRule), 2);
                    $contribution->insurance_amount = round($contribution->amount * ($rule->insurance_allocation / $totalRule), 2);
                }
            } else {
                $contribution->shares_amount = 0;
                $contribution->insurance_amount = 0;
            }

            $newProfile = $contribution->only(['amount', 'type', 'shares_amount', 'insurance_amount']);

            DB::transaction(function () use ($contribution, $keyId, $user, $oldProfile, $newProfile) {
                // Individual loops guarantee secondary observer propagation
                foreach (ShareLedger::where('contribution_id', $keyId)->lockForUpdate()->get() as $ledger) {
                    $ledger->credit = $contribution->shares_amount;
                    $ledger->save();
                }

                foreach (InsuranceLedger::where('contribution_id', $keyId)->lockForUpdate()->get() as $ledger) {
                    $ledger->credit = $contribution->insurance_amount;
                    $ledger->save();
                }

                $schedule = ContributionSchedule::where('borrower_id', $contribution->borrower_id)
                    ->where('period', $contribution->period)->lockForUpdate()->first();

                if ($schedule) {
                    $schedule->paid_amount = $contribution->amount;
                    $schedule->balance = max(0, $schedule->expected_amount - $contribution->amount);
                    $schedule->status = ($schedule->balance <= 0) ? 'paid' : (($schedule->paid_amount > 0) ? 'partial' : 'pending');
                    $schedule->save();
                }

                DB::table('central_audit_logs')->insert([
                    'user_id'          => Auth::id() ?? 1,
                    'log_category'     => 'financial',
                    'action_slug'      => 'contribution_amended',
                    'auditable_type'   => 'App\Models\Contribution',
                    'auditable_id'     => $contribution->id,
                    'description_memo' => "Administrative Correction: Modified financial contribution receipt record row #{$contribution->id}.",
                    'operator_name'    => $user ? $user->name : 'System Security',
                    'operator_email'   => $user ? $user->email : 'admin@chama.test',
                    'before_state'     => json_encode($oldProfile),
                    'after_state'      => json_encode($newProfile),
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        }
    }
}
