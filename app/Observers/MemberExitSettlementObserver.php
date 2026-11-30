<?php

namespace App\Observers;

use App\Models\MemberExitSettlement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MemberExitSettlementObserver
{
    public function created(MemberExitSettlement $settlement): void
    {
        $user = Auth::user();
        $memberName = $settlement->borrower ? $settlement->borrower->firstname . ' ' . $settlement->borrower->lastname : 'Chama Member';

        DB::transaction(function () use ($settlement, $user, $memberName) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => $settlement->authorized_by_user_id ?? Auth::id() ?? 1,
                'log_category'     => 'financial',
                'action_slug'      => 'member_exit_settlement_processed',
                'auditable_type'   => 'App\Models\MemberExitSettlement',
                'auditable_id'     => $settlement->id,
                'description_memo' => "Member [{$memberName}] completed exit structural layout procedure. Net Cash Refunded: KES " . number_format($settlement->net_cash_refunded ?? 0, 2),
                'operator_name'    => $user ? $user->name : 'System Security Desk',
                'operator_email'   => $user ? $user->email : 'admin@chama.test',
                'before_state'     => null,
                'after_state'      => json_encode($settlement->only(['net_cash_refunded', 'settlement_date', 'status'])),
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });
    }

    public function updated(MemberExitSettlement $settlement): void
    {
        if ($settlement->isDirty('status')) {
            $user = Auth::user();
            
            DB::transaction(function () use ($settlement, $user) {
                DB::table('central_audit_logs')->insert([
                    'user_id'          => Auth::id() ?? 1,
                    'log_category'     => 'financial',
                    'action_slug'      => 'member_exit_settlement_updated',
                    'auditable_type'   => 'App\Models\MemberExitSettlement',
                    'auditable_id'     => $settlement->id,
                    'description_memo' => "Exit settlement voucher status for pointer row #{$settlement->id} set to [" . strtoupper($settlement->status) . "].",
                    'operator_name'    => $user ? $user->name : 'System Security Desk',
                    'operator_email'   => $user ? $user->email : 'admin@chama.test',
                    'before_state'     => json_encode(['status' => $settlement->getOriginal('status')]),
                    'after_state'      => json_encode(['status' => $settlement->status]),
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        }
    }

    public function deleted(MemberExitSettlement $settlement): void
    {
        $user = Auth::user();

        DB::transaction(function () use ($settlement, $user) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => Auth::id() ?? 1,
                'log_category'     => 'financial',
                'action_slug'      => 'member_exit_settlement_deleted',
                'auditable_type'   => 'App\Models\MemberExitSettlement',
                'auditable_id'     => $settlement->id,
                'description_memo' => "Revoked and purged exit settlement accounting voucher parameters for row ledger pointer #{$settlement->id}.",
                'operator_name'    => $user ? $user->name : 'System Security Desk',
                'operator_email'   => $user ? $user->email : 'admin@chama.test',
                'before_state'     => json_encode($settlement->only(['id', 'borrower_id', 'net_cash_refunded'])),
                'after_state'      => null,
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });
    }
}
