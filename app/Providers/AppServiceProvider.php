<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

use App\Models\Setting;
use App\Models\Borrower;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\WelfareClaim;
use App\Models\MemberExitSettlement;

use App\Observers\SettingObserver;
use App\Observers\BorrowerObserver;
use App\Observers\ContributionObserver;
use App\Observers\LoanObserver;
use App\Observers\WelfareClaimObserver;
use App\Observers\MemberExitSettlementObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // =========================================================================
        // HIGH-CONCURRENCY SQLite WAL MODE ENFORCEMENT PROTOCOL
        // =========================================================================
        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA journal_mode = WAL;');
                DB::statement('PRAGMA synchronous = NORMAL;');
            } catch (\Exception $e) {
                // Safeguard catch block preventing localized database lock deployment crashes
                logger()->error('Failed to initialize engine WAL performance configuration parameters: ' . $e->getMessage());
            }
        }

        // 1. AUTOMATIC SYSTEM EVENT: Capture User Logins
        Event::listen(Login::class, function ($event) {
            DB::transaction(function () use ($event) {
                DB::table('central_audit_logs')->insert([
                    'user_id'          => $event->user->id,
                    'log_category'     => 'system',
                    'action_slug'      => 'user_login',
                    'auditable_type'   => 'App\Models\User',
                    'auditable_id'     => $event->user->id,
                    'description_memo' => "User Account [{$event->user->name}] signed in securely from terminal browser console platform.",
                    'operator_name'    => $event->user->name,
                    'operator_email'   => $event->user->email,
                    'before_state'     => null,
                    'after_state'      => null,
                    'ip_address'       => request()->ip(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });
        });

        // 2. AUTOMATIC SYSTEM EVENT: Capture User Logouts
        Event::listen(Logout::class, function ($event) {
            if ($event->user) {
                DB::transaction(function () use ($event) {
                    DB::table('central_audit_logs')->insert([
                        'user_id'          => $event->user->id,
                        'log_category'     => 'system',
                        'action_slug'      => 'user_logout',
                        'auditable_type'   => 'App\Models\User',
                        'auditable_id'     => $event->user->id,
                        'description_memo' => "User Account [{$event->user->name}] logged out completely closing session records.",
                        'operator_name'    => $event->user->name,
                        'operator_email'   => $event->user->email,
                        'before_state'     => null,
                        'after_state'      => null,
                        'ip_address'       => request()->ip(),
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                });
            }
        });

        // Model Observer Assignments
        Setting::observe(SettingObserver::class);
        Borrower::observe(BorrowerObserver::class);
        Contribution::observe(ContributionObserver::class);
        Loan::observe(LoanObserver::class);
        WelfareClaim::observe(WelfareClaimObserver::class);
        MemberExitSettlement::observe(MemberExitSettlementObserver::class);
        \App\Models\SystemRule::observe(\App\Observers\SystemRuleObserver::class);

    }
}
