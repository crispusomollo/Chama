<?php

namespace App\Observers;

use App\Models\Borrower;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BorrowerObserver
{
    public function created(Borrower $borrower): void
    {
        $user = Auth::user();

        DB::transaction(function () use ($borrower, $user) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => Auth::id() ?? 1,
                'log_category'     => 'system',
                'action_slug'      => 'member_created',
                'auditable_type'   => 'App\Models\Borrower',
                'auditable_id'     => $borrower->id,
                'description_memo' => "Successfully onboarded and registered a brand new member profile workspace entry for [{$borrower->firstname} {$borrower->lastname}] with Mobile Line: [{$borrower->contact_no}].",
                'operator_name'    => $user ? $user->name : 'System Administrator',
                'operator_email'   => $user ? $user->email : 'admin@chama.test',
                'before_state'     => null,
                'after_state'      => json_encode($borrower->only(['firstname', 'lastname', 'contact_no', 'email', 'tax_id'])),
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });
    }

    public function updated(Borrower $borrower): void
    {
        $dirtyFields = $borrower->getDirty();
        unset($dirtyFields['updated_at'], $dirtyFields['created_at']);
        
        if (count($dirtyFields) > 0) {
            $oldValues = [];
            $newValues = [];

            foreach ($dirtyFields as $field => $newValue) {
                $oldValues[$field] = $borrower->getOriginal($field);
                $newValues[$field] = $newValue;
            }

            $user = Auth::user();

            DB::transaction(function () use ($borrower, $user, $oldValues, $newValues) {
                DB::table('central_audit_logs')->insert([
                    'user_id'          => Auth::id() ?? 1,
                    'log_category'     => 'system',
                    'action_slug'      => 'member_particulars_updated',
                    'auditable_type'   => 'App\Models\Borrower',
                    'auditable_id'     => $borrower->id,
                    'description_memo' => "Altered member registration records or contact properties for profile ID #{$borrower->id} [{$borrower->firstname} {$borrower->lastname}].",
                    'operator_name'    => $user ? $user->name : 'System Administrator',
                    'operator_email'   => $user ? $user->email : 'admin@chama.test',
                    'before_state'     => json_encode($oldValues),
                    'after_state'      => json_encode($newValues),
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        }
    }

    public function deleted(Borrower $borrower): void
    {
        $user = Auth::user();

        DB::transaction(function () use ($borrower, $user) {
            DB::table('central_audit_logs')->insert([
                'user_id'          => Auth::id() ?? 1,
                'log_category'     => 'system',
                'action_slug'      => 'member_profile_deleted',
                'auditable_type'   => 'App\Models\Borrower',
                'auditable_id'     => $borrower->id,
                'description_memo' => "Permanently deleted group membership account for member ID #{$borrower->id} [{$borrower->firstname} {$borrower->lastname}].",
                'operator_name'    => $user ? $user->name : 'System Administrator',
                'operator_email'   => $user ? $user->email : 'admin@chama.test',
                'before_state'     => json_encode($borrower->only(['firstname', 'lastname', 'contact_no'])),
                'after_state'       => null,
                'ip_address'       => request()->ip(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });
    }
}
