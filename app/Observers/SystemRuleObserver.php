<?php

namespace App\Observers;

use App\Models\SystemRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SystemRuleObserver
{
    public function created(SystemRule $rule): void
    {
        $user = Auth::user();
        $milestone = $rule->effective_from
            ? \Carbon\Carbon::parse($rule->effective_from)->format('d M Y')
            : 'N/A';

        DB::table('central_audit_logs')->insert([
            'user_id'          => Auth::id() ?? 1,
            'log_category'     => 'system',
            'action_slug'      => 'policy_rule_created',
            'auditable_type'   => SystemRule::class,
            'auditable_id'     => $rule->id,
            'description_memo' => "Deployed new Financial Policy Set (#POL-" . str_pad($rule->id, 3, '0', STR_PAD_LEFT) . ") effective {$milestone}. Monthly Target: KES " . number_format((float) $rule->monthly_contribution, 2) . ", Interest: {$rule->interest_rate}%.",
            'operator_name'    => $user ? $user->name : 'System Administrator',
            'operator_email'   => $user ? $user->email : 'admin@chama.test',
            'before_state'     => null,
            'after_state'      => json_encode($rule->toArray()),
            'ip_address'       => request()->ip(),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    }

    public function updated(SystemRule $rule): void
    {
        $ignored = ['updated_at', 'created_at'];
        $dirty = array_diff_key($rule->getDirty(), array_flip($ignored));

        if (empty($dirty)) {
            return;
        }

        $user = Auth::user();
        $before = [];
        $after = [];
        $changeDescriptions = [];

        foreach ($dirty as $field => $newValue) {
            $oldValue = $rule->getOriginal($field);
            $before[$field] = $oldValue;
            $after[$field] = $newValue;

            $label = ucwords(str_replace('_', ' ', $field));
            $oldDisplay = is_bool($oldValue) ? ($oldValue ? 'Active' : 'Historical') : (string) ($oldValue ?? 'null');
            $newDisplay = is_bool($newValue) ? ($newValue ? 'Active' : 'Historical') : (string) ($newValue ?? 'null');

            $changeDescriptions[] = "{$label}: '{$oldDisplay}' → '{$newDisplay}'";
        }

        $milestone = $rule->effective_from
            ? \Carbon\Carbon::parse($rule->effective_from)->format('d M Y')
            : "#{$rule->id}";

        DB::table('central_audit_logs')->insert([
            'user_id'          => Auth::id() ?? 1,
            'log_category'     => 'system',
            'action_slug'      => 'policy_rule_updated',
            'auditable_type'   => SystemRule::class,
            'auditable_id'     => $rule->id,
            'description_memo' => "Updated Financial Policy ({$milestone}): " . implode('; ', $changeDescriptions) . ".",
            'operator_name'    => $user ? $user->name : 'System Administrator',
            'operator_email'   => $user ? $user->email : 'admin@chama.test',
            'before_state'     => json_encode($before),
            'after_state'      => json_encode($after),
            'ip_address'       => request()->ip(),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    }
}

