<?php

namespace App\Services;

use App\Models\CentralAuditLog;
use Illuminate\Support\Facades\Auth;

class AuditTrailService
{
    /**
     * 🏁 THE RECONCILIATION GATEKEEPER PIPELINE
     * Records any incoming activity log into its proper system stream category [source: 2].
     */
    public static function log(
        string $category, 
        string $actionSlug, 
        string $description, 
        $model = null, 
        ?array $before = null, 
        ?array $after = null
    ): void {
        $user = Auth::user();

        // Enforce strict category checks to eliminate schema drift bugs [source: 2]
        $category = in_array(strtolower($category), ['financial', 'system']) ? strtolower($category) : 'system';

        CentralAuditLog::create([
            'log_category'     => $category,
            'user_id'          => Auth::id(),
            'operator_name'    => $user ? $user->name : 'System Scheduler Cron',
            'operator_email'   => $user ? $user->email : 'scheduler@chama.test',
            'action_slug'      => $actionSlug,
            'auditable_type'   => $model ? get_class($model) : null,
            'auditable_id'     => $model ? $model->id : null,
            'description_memo' => $description,
            'before_state'     => $before,
            'after_state'      => $after,
            'ip_address'       => request()->ip() ?? '127.0.0.1',
            'user_agent'       => request()->userAgent()
        ]);
    }
}

