<?php

namespace App\Observers;

use App\Models\WelfareClaim;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WelfareClaimObserver
{
    public function created(WelfareClaim $claim): void
    {
        $user = Auth::user();
        $memberName = $claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Chama Member';

        DB::transaction(function () use ($claim, $user, $memberName) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => Auth::id() ?? 1,
                'log_category'     => 'financial',
                'action_slug'      => 'welfare_request',
                'auditable_type'   => 'App\Models\WelfareClaim',
                'auditable_id'     => $claim->id,
                'description_memo' => "Emergency Milestone Logged: Member [{$memberName}] requested a social welfare claim of KES " . number_format($claim->amount_requested, 2),
                'operator_name'    => $user ? $user->name : 'System Service',
                'operator_email'   => $user ? $user->email : 'automatic@chama.test',
                'before_state'     => null,
                'after_state'      => json_encode($claim->only(['amount_requested', 'claim_type', 'status'])),
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });
    }

    public function updated(WelfareClaim $claim): void
    {
        if ($claim->isDirty('status')) {
            $user = Auth::user();
            $memberName = $claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Chama Member';

            $oldStatus = $claim->getOriginal('status');
            $newStatus = $claim->status;
            $actionLabel = ($newStatus === 'approved') ? 'welfare_approved' : (($newStatus === 'rejected') ? 'welfare_rejected' : 'welfare_modified');

            DB::transaction(function () use ($claim, $user, $memberName, $oldStatus, $newStatus, $actionLabel) {
                DB::table('central_audit_logs')->insert([
                    'user_id'          => Auth::id() ?? 1,
                    'log_category'     => 'financial',
                    'action_slug'      => $actionLabel,
                    'auditable_type'   => 'App\Models\WelfareClaim',
                    'auditable_id'     => $claim->id,
                    'description_memo' => "Welfare request #{$claim->id} for [{$memberName}] status shifted from [{$oldStatus}] to [{$newStatus}].",
                    'operator_name'    => $user ? $user->name : 'System Security',
                    'operator_email'   => $user ? $user->email : 'admin@chama.test',
                    'before_state'     => json_encode(['status' => $oldStatus]),
                    'after_state'      => json_encode(['status' => $newStatus, 'amount_approved' => $claim->amount_approved]),
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        }
    }
}
