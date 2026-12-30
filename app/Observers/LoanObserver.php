<?php

namespace App\Observers;

use App\Models\Loan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoanObserver
{
    public function created(Loan $loan): void
    {
        $user = Auth::user();
        $memberName = $loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Chama Borrower';

        DB::transaction(function () use ($loan, $user, $memberName) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => Auth::id() ?? 1,
                'log_category'     => 'financial',
                'action_slug'      => 'loan_application',
                'auditable_type'   => 'App\Models\Loan',
                'auditable_id'     => $loan->id,
                'description_memo' => "New Credit Application: Registered a loan request of KES " . number_format($loan->amount, 2) . " for member [{$memberName}].",
                'operator_name'    => $user ? $user->name : 'System Automated Service',
                'operator_email'   => $user ? $user->email : 'automatic@chama.test',
                'before_state'     => null,
                'after_state'      => json_encode($loan->only(['amount', 'interest_amount', 'duration_months', 'application_status'])),
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });
    }

    public function updated(Loan $loan): void
    {
        if ($loan->isDirty('application_status') || $loan->isDirty('loan_status')) {
            // Skip duplicate generic log when handled explicitly by LoanController::reverseLoan()
            if (in_array($loan->loan_status, ['reversed', 'cancelled'], true)) {
                return;
            }

            $user = Auth::user();
            $memberName = $loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Chama Borrower';

            $oldAppStatus  = $loan->getOriginal('application_status');
            $newAppStatus  = $loan->application_status;
            $oldLoanStatus = $loan->getOriginal('loan_status');
            $newLoanStatus = $loan->loan_status;

            $actionLabel = 'loan_modified';
            $summaryText = "Loan account #{$loan->id} particulars modified.";

            if ($loan->isDirty('application_status')) {
                if ($newAppStatus === 'approved') {
                    $actionLabel = 'loan_approved';
                    $summaryText = "Executive Board Approval: Authorized credit account request #{$loan->id} for [{$memberName}]. Principal: KES " . number_format($loan->amount, 2);
                } elseif ($newAppStatus === 'rejected') {
                    $actionLabel = 'loan_rejected';
                    $summaryText = "Credit Application Rejected: Denied loan account request #{$loan->id} for [{$memberName}].";
                }
            }

            if ($loan->isDirty('loan_status') && $newLoanStatus === 'active' && $oldLoanStatus !== 'active') {
                $actionLabel = 'loan_disbursed';
                $summaryText = "Capital Vault Disbursement: Released KES " . number_format($loan->amount, 2) . " to member [{$memberName}].";
            }

            DB::transaction(function () use ($loan, $user, $actionLabel, $summaryText, $oldAppStatus, $newAppStatus, $oldLoanStatus, $newLoanStatus) {
                DB::table('central_audit_logs')->insert([
                    'user_id'          => Auth::id() ?? 1,
                    'log_category'     => $actionLabel === 'loan_modified' ? 'system' : 'financial',
                    'action_slug'      => $actionLabel,
                    'auditable_type'   => 'App\Models\Loan',
                    'auditable_id'     => $loan->id,
                    'description_memo' => $summaryText,
                    'operator_name'    => $user ? $user->name : 'System Security',
                    'operator_email'   => $user ? $user->email : 'admin@chama.test',
                    'before_state'     => json_encode(['application_status' => $oldAppStatus, 'loan_status' => $oldLoanStatus]),
                    'after_state'      => json_encode(['application_status' => $newAppStatus, 'loan_status' => $newLoanStatus]),
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        }
    }
}
