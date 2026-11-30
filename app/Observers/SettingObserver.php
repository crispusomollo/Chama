<?php

namespace App\Observers;

use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SettingObserver
{
    public function updated(Setting $setting): void
    {
        if ($setting->isDirty('value')) {
            $user = Auth::user();
            $key = $setting->key;
            $oldVal = $setting->getOriginal('value');
            $newVal = $setting->value;

            $humanLabel = ucwords(str_replace(['scoring_', '_'], ['', ' '], $key));

            $classification = (str_starts_with($key, 'scoring_') || $key === 'reporting_currency') 
                ? 'system' 
                : 'financial';

            DB::transaction(function () use ($setting, $user, $key, $oldVal, $newVal, $humanLabel, $classification) {
                DB::table('central_audit_logs')->insert([
                    'user_id'          => Auth::id() ?? 1,
                    'log_category'     => $classification,
                    'action_slug'      => 'setting_policy_altered',
                    'auditable_type'   => 'App\Models\Setting', // 🔥 FIXED: Column renamed
                    'auditable_id'     => $setting->id,         // 🔥 FIXED: Column renamed
                    'description_memo' => "Modified global system policy parameter [{$humanLabel}].",
                    'operator_name'    => $user ? $user->name : 'System Administrator',
                    'operator_email'   => $user ? $user->email : 'admin@chama.test',
                    'before_state'     => json_encode([$key => $oldVal]), 
                    'after_state'      => json_encode([$key => $newVal]), 
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        }
    }
}
