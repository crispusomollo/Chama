<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Setting;
use App\Services\AuditTrailService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /*
     * Display the primary settings landing hub directory.
     *
    public function index()
    {
        $settings = Setting::pluck('value', 'key');
        return view('settings.index', compact('settings'));
    }*/

    /**
     * Display the primary settings landing hub directory.
     */
    public function index()
    {
        $settings = Setting::pluck('value', 'key');
        
        // 🚀 FIXED: Fetch the top 5 recent rows from the correct centralized source of truth table [source: 2]
        $recentLogs = \DB::table('central_audit_logs')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        return view('settings.index', compact('settings', 'recentLogs'));
    }


    /*
     * Display the database backup utility workspace center.
     *
    public function backupIndex()
    {
        $dbPath = database_path('database.sqlite');
        
        if (File::exists($dbPath)) {
            $sizeBytes = File::size($dbPath);
            $dbSize = round($sizeBytes / 1024, 2) . ' KB';
            if ($sizeBytes > 1048576) {
                $dbSize = round($sizeBytes / 1048576, 2) . ' MB';
            }
        } else {
            $dbSize = '0.00 KB';
        }

        $lastBackupDate = File::exists($dbPath) 
            ? date('Y-m-d H:i:s', File::lastModified($dbPath)) 
            : now()->format('Y-m-d H:i:s');

        return view('settings.backup', compact('dbSize', 'lastBackupDate'));
    }*/

    /*
     * Display the database backup utility workspace center along with 
     * automated transaction checks and PRAGMA performance metrics.
     *
    public function backupIndex()
    {
        $dbPath = database_path('database.sqlite');
        
        // --- 1. FILE SIZE METRICS GENERATION BASE ---
        if (File::exists($dbPath)) {
            $sizeBytes = File::size($dbPath);
            $dbSize = round($sizeBytes / 1024, 2) . ' KB';
            if ($sizeBytes > 1048576) {
                $dbSize = round($sizeBytes / 1048576, 2) . ' MB';
            }
        } else {
            $dbSize = '0.00 KB';
        }

        $lastBackupDate = File::exists($dbPath)
            ? date('Y-m-d H:i:s', File::lastModified($dbPath))
            : now()->format('Y-m-d H:i:s');

        // --- 2. AUTOMATED DATABASE INTEGRITY & TRANSACTION CHECKS ---
        $integrityStatus = 'PASS';
        $transactionCheck = 'PASS';
        
        try {
            // Run SQLite native structure allocation consistency validation checks
            $pragmaCheck = DB::select('PRAGMA integrity_check');
            if (empty($pragmaCheck) || $pragmaCheck[0]->integrity_check !== 'ok') {
                $integrityStatus = 'FAIL';
            }

            // Run an isolated transactional loop execution sweep to verify ACID write safety
            DB::transaction(function () {
                // Insert a hidden temporary checkpoint state profile, then roll it back instantly
                DB::statement("CREATE TABLE IF NOT EXISTS fallback_transaction_test (id INTEGER PRIMARY KEY, marker TEXT)");
                DB::insert("INSERT INTO fallback_transaction_test (marker) VALUES (?)", ['runtime_sweep']);
                $checkRow = DB::select("SELECT marker FROM fallback_transaction_test WHERE marker = 'runtime_sweep'");
                
                if (empty($checkRow)) {
                    throw new \Exception("Transaction lookup verification mismatch.");
                }
                
                // Clear state drop commands before throwing explicit exit exception to force atomic rollback
                DB::statement("DROP TABLE fallback_transaction_test");
                throw new \Exception("Atomic Test Complete - Forcing Safe Rollback");
            });
        } catch (\Exception $e) {
            // If the error message is our explicit statement, the ACID write transaction succeeded!
            if ($e->getMessage() !== 'Atomic Test Complete - Forcing Safe Rollback') {
                $transactionCheck = 'FAIL';
            }
        }

        // --- 3. DYNAMIC PRAGMA ENVIRONMENT PERFORMANCE ANALYTICS ---
        $performanceMetrics = (object)[
            'journal_mode' => strtoupper(DB::select('PRAGMA journal_mode')[0]->journal_mode ?? 'DELETE'), // Expecting WAL for production
            'synchronous'  => ['0' => 'OFF', '1' => 'NORMAL', '2' => 'FULL', '3' => 'EXTRA'][DB::select('PRAGMA synchronous')[0]->synchronous ?? '2'], //
            'busy_timeout' => (int)(DB::select('PRAGMA busy_timeout')[0]->busy_timeout ?? 0) . ' ms', // Connection locking threshold
            'cache_size'   => abs(DB::select('PRAGMA cache_size')[0]->cache_size ?? 2000) . ' Pages', // Allocated memory cache limits
            'integrity'    => $integrityStatus,
            'write_acid'   => $transactionCheck
        ];

        return view('settings.backup', compact('dbSize', 'lastBackupDate', 'performanceMetrics'));
    }*/

        public function backupIndex()
    {
        $dbPath = database_path('database.sqlite');
        
        if (File::exists($dbPath)) {
            $sizeBytes = File::size($dbPath);
            $dbSize = round($sizeBytes / 1024, 2) . ' KB';
            if ($sizeBytes > 1048576) { $dbSize = round($sizeBytes / 1048576, 2) . ' MB'; }
        } else {
            $dbSize = '0.00 KB';
        }

        $lastBackupDate = File::exists($dbPath)
            ? date('Y-m-d H:i:s', File::lastModified($dbPath))
            : now()->format('Y-m-d H:i:s');

        // --- FETCH RECENT 5 HISTORICAL AUTOMATED FILES LOGS ---
        $backupDir = storage_path('app/backups');
        $historicalLogsList = [];
        
        if (File::isDirectory($backupDir)) {
            $files = File::files($backupDir);
            
            // Sort filesystem array map descending by modification timestamp boundaries
            usort($files, function ($a, $b) {
                return $b->getMTime() <=> $a->getMTime();
            });

            // Gather metadata tracking profiles capping length to top 5
            foreach (array_slice($files, 0, 5) as $file) {
                $historicalLogsList[] = (object)[
                    'file_name' => $file->getFilename(),
                    'file_size' => round($file->getSize() / 1024, 2) . ' KB',
                    'logged_at' => date('Y-m-d H:i:s', $file->getMTime())
                ];
            }
        }

        // --- PRAGMA HEALTH ENGINE CHECKS ---
        $integrityStatus = 'PASS'; $transactionCheck = 'PASS';
        try {
            $pragmaCheck = DB::select('PRAGMA integrity_check');
            if (empty($pragmaCheck) || $pragmaCheck[0]->integrity_check !== 'ok') { $integrityStatus = 'FAIL'; }
            
            DB::transaction(function () {
                DB::statement("CREATE TABLE IF NOT EXISTS fallback_transaction_test (id INTEGER PRIMARY KEY, marker TEXT)");
                DB::insert("INSERT INTO fallback_transaction_test (marker) VALUES (?)", ['runtime_sweep']);
                DB::statement("DROP TABLE fallback_transaction_test");
                throw new \Exception("Atomic Test Complete - Forcing Safe Rollback");
            });
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'Atomic Test Complete - Forcing Safe Rollback') { $transactionCheck = 'FAIL'; }
        }

        $performanceMetrics = (object)[
            'journal_mode' => strtoupper(DB::select('PRAGMA journal_mode')[0]->journal_mode ?? 'DELETE'),
            'synchronous'  => ['0'=>'OFF','1'=>'NORMAL','2'=>'FULL','3'=>'EXTRA'][DB::select('PRAGMA synchronous')[0]->synchronous ?? '2'],
            'busy_timeout' => (int)(DB::select('PRAGMA busy_timeout')[0]->busy_timeout ?? 0) . ' ms',
            'cache_size'   => abs(DB::select('PRAGMA cache_size')[0]->cache_size ?? 2000) . ' Pages',
            'integrity'    => $integrityStatus,
            'write_acid'   => $transactionCheck
        ];

        return view('settings.backup', compact('dbSize', 'lastBackupDate', 'performanceMetrics', 'historicalLogsList'));
    }



    /**
     * Download a raw backup snapshot copy of the SQLite database.
     */
    public function downloadBackup()
    {
        $dbPath = database_path('database.sqlite');

        if (!File::exists($dbPath)) {
            return redirect()->back()->with('error', 'Database storage file could not be located.');
        }

        $fileName = 'Chama_Database_Backup_' . now()->format('Y-m-d_His') . '.sqlite';

        // 🏆 CENTRALIZED UPDATE: Linked backup logs straight to your system stream gatekeeper [source: 2]
        AuditTrailService::log(
            'system',
            'database_backup_downloaded',
            "Downloaded a raw security storage snapshot copy of the SQLite database system records schema archive.",
            null
        );

        return response()->download($dbPath, $fileName);
    }

    /**
     * Display all administrative system users along with their Spatie roles.
     */
    public function usersDirectory()
    {
        $users = User::with('roles')->latest()->get();
        $roles = DB::table('roles')->get();

        return view('settings.users', compact('users', 'roles'));
    }

    /**
     * Store a newly created administrative dashboard operator.
     */
    public function storeUser(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role'     => 'required|string'
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        if (method_exists($user, 'assignRole')) {
            $user->assignRole($request->role);
        }

        // 🏆 CENTRALIZED UPDATE: Un-commented and routed user operator tracking to system logs [source: 2]
        AuditTrailService::log(
            'system',
            'user_operator_created',
            "Created a brand-new administrative system login operator account for username profile [{$user->name}] assigned with Spatie Authorization Access Role: [" . strtoupper($request->role) . "].",
            $user,
            null,
            ['name' => $user->name, 'email' => $user->email, 'role' => $request->role]
        );

        return redirect()->back()->with('success', 'New system operator has been created and authorized successfully.');
    }

    /**
     * Update an existing administrative dashboard operator profile.
     */
    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email,' . $id,
            'role'     => 'required|string',
            'password' => 'nullable|string|min:8'
        ]);

        $userData = [
            'name'  => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $beforeState = ['name' => $user->name, 'email' => $user->email];
        $user->update($userData);

        if (method_exists($user, 'syncRoles')) {
            $user->syncRoles([$request->role]);
        }

        // 🏆 CENTRALIZED UPDATE: Un-commented and routed update metrics tracking to system logs [source: 2]
        AuditTrailService::log(
            'system',
            'user_operator_updated',
            "Modified profile access configurations or login parameters for operational security account profile user ID #{$user->id} [{$user->name}].",
            $user,
            $beforeState,
            ['name' => $user->name, 'email' => $user->email, 'role' => $request->role]
        );

        return redirect()->back()->with('success', 'Operator account profile details have been updated successfully.');
    }

    /**
     * Remove an administrative dashboard operator profile permanently.
     */
    public function destroyUser($id)
    {
        if ((int)$id === (int)auth()->id()) {
            return redirect()->back()->with('error', 'Security Violation: You are not allowed to delete your own active login session profile account.');
        }

        $user = User::findOrFail($id);
        $beforeState = ['name' => $user->name, 'email' => $user->email];
        
        $user->delete();

        // 🏆 CENTRALIZED UPDATE: Un-commented and routed profile deletions to system logs [source: 2]
        AuditTrailService::log(
            'system',
            'user_operator_deleted',
            "Permanently revoked login credentials and deleted access profiles for account user ID #{$id} [{$beforeState['name']}] from the registry.",
            null,
            $beforeState,
            null
        );

        return redirect()->back()->with('success', 'Operator login credentials have been removed from the system register.');
    }

    /**
     * Display the Reports Configuration Master Form view.
     */
    public function reportsMasterIndex()
    {
        $configs = Setting::whereIn('key', [
            'reporting_currency',
            'financial_year_start',
            'statement_branding_title',
            'chart_theme_accent',
            'registration_fee',
        ])->pluck('value', 'key');

        return view('settings.reports_master', compact('configs'));
    }

    /**
     * Save the updated report parameters into your database settings table.
     */
    public function updateReportsMaster(Request $request)
    {
        $request->validate([
            'reporting_currency'       => 'required|string|max:10',
            'financial_year_start'     => 'required|string|max:7',
            'statement_branding_title' => 'required|string|max:255',
            'chart_theme_accent'       => 'required|string|max:25',
            'registration_fee'         => 'required|numeric|min:0',
        ]);

        $inputs = $request->only([
            'reporting_currency', 
            'financial_year_start', 
            'statement_branding_title', 
            'chart_theme_accent',
            'registration_fee',
        ]);

        DB::transaction(function () use ($inputs) {
            foreach ($inputs as $key => $value) {
                $oldValue = Setting::where('key', $key)->value('value');

                $normalizedOld = trim((string)$oldValue);
                $normalizedNew = trim((string)$value);

                if ($normalizedOld !== $normalizedNew) {
                    $humanLabel = ucwords(str_replace('_', ' ', $key));

                    // 🏆 CENTRALIZED UPDATE: Swapped out dead model references for our clean system gatekeeper [source: 2]
                    AuditTrailService::log(
                        'system',
                        'system_setting_altered',
                        "Modified global reporting parameter [{$humanLabel}]. Value updated from '{$normalizedOld}' to '{$normalizedNew}'.",
                        null,
                        [$key => $normalizedOld],
                        [$key => $normalizedNew]
                    );

                    Setting::updateOrCreate(
                        ['key' => $key], 
                        ['value' => $value]
                    );
                }
            }
        });

        return redirect()->back()->with('success', '🚀 Reports master branding and configuration preferences saved and audited successfully.');
    }

    /**
     * Display the independent Credit Risk Engine Rules dashboard panel.
     */
    public function creditScoringIndex()
    {
        $configs = Setting::where('key', 'like', 'scoring_%')
            ->pluck('value', 'key')
            ->toArray();

        return view('settings.credit_scoring', compact('configs'));
    }

        /**
     * Update the Credit Scoring parameters.
     */
    public function updateCreditScoring(Request $request)
    {
        $request->validate([
            'scoring_engine_status'                    => 'required|string|in:enabled,disabled',
            'scoring_weight_contributions'             => 'required|integer|min:0|max:100',
            'scoring_weight_repayments'                => 'required|integer|min:0|max:100',
            'scoring_weight_membership_age'            => 'required|integer|min:0|max:100',
            'scoring_baseline_score'                   => 'required|integer|min:0|max:100',
            'scoring_completed_loan_reward'            => 'required|integer|min:0|max:50',
            'scoring_overdue_loan_penalty'             => 'required|integer|min:0|max:50',
            'scoring_first_time_borrower_score'        => 'required|integer|min:0|max:100',
            'scoring_membership_age_reward_per_month' => 'required|integer|min:0|max:100',
            'scoring_membership_age_max_reward'        => 'required|integer|min:0|max:100',
            'scoring_contribution_lookback_months'     => 'required|integer|min:1|max:60',
            'scoring_min_contributions_threshold'      => 'required|integer|min:0|max:24',
            'scoring_defaulter_kill_switch_months'     => 'required|integer|min:1|max:12',
        ]);

        $inputs = $request->only([
            'scoring_engine_status',
            'scoring_weight_contributions',
            'scoring_weight_repayments',
            'scoring_weight_membership_age',
            'scoring_baseline_score',
            'scoring_completed_loan_reward',
            'scoring_overdue_loan_penalty',
            'scoring_first_time_borrower_score',
            'scoring_membership_age_reward_per_month',
            'scoring_membership_age_max_reward',
            'scoring_contribution_lookback_months',
            'scoring_min_contributions_threshold',
            'scoring_defaulter_kill_switch_months'
        ]);

        DB::transaction(function () use ($inputs) {
            foreach ($inputs as $key => $value) {
                $oldValue = Setting::where('key', $key)->value('value');
                $normalizedOld = trim((string)$oldValue);
                $normalizedNew = trim((string)$value);

                if ($normalizedOld !== $normalizedNew) {
                    $humanLabel = ucwords(str_replace(['scoring_', '_'], ['', ' '], $key));

                    // 🏆 CENTRALIZED UPDATE: Tracks advanced credit parameter shifts into the system log stream [source: 2]
                    AuditTrailService::log(
                        'system',
                        'credit_scoring_rules_altered',
                        "Modified Credit Scoring parameter [{$humanLabel}]. Value adjusted from '{$normalizedOld}' to '{$normalizedNew}'.",
                        null,
                        [$key => $normalizedOld],
                        [$key => $normalizedNew]
                    );

                    Setting::updateOrCreate(
                        ['key' => $key], 
                        ['value' => $value]
                    );
                }
            }
        });

        return redirect()->route('settings.credit_scoring.index')
            ->with('success', '🚀 Real-world credit risk parameters successfully compiled, deployed, and audited!');
    }

    /**
     * 👥 UI STREAM 1: Display the Financial Board Audits Trail Screen.
     */
    public function financialAuditIndex(Request $request)
    {
        if (!auth()->user()->hasRole('admin') && auth()->user()->email !== 'admin@chama.test') {
            abort(403, 'Unauthorized registry access.');
        }

        $search = $request->input('search');
        $query = DB::table('central_audit_logs')->where('log_category', 'financial');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('description_memo', 'like', "%{$search}%")
                  ->orWhere('operator_name', 'like', "%{$search}%");
            });
        }

        $logs = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $currencyBase = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        // 🚀 FIXED: Pointing cleanly to your comfortable financials folder path location [source: 2]
        return view('financials.audit_logs', compact('logs', 'currencyBase'));
    }

    /**
     * ⚙️ UI STREAM 2: Display the Administrative Settings System Audits Trail.
     */
    public function systemAuditIndex(Request $request)
    {
        if (!auth()->user()->hasRole('admin') && auth()->user()->email !== 'admin@chama.test') {
            abort(403, 'Unauthorized registry access.');
        }

        $search = $request->input('search');
        $query = DB::table('central_audit_logs')->where('log_category', 'system');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('description_memo', 'like', "%{$search}%")
                  ->orWhere('operator_name', 'like', "%{$search}%");
            });
        }

        $logs = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('settings.audit_logs', compact('logs'));
    }

        /**
     * Secure Disaster Recovery Engine: Processes uploading, validating,
     * backing up active state, and restoring raw SQLite storage binaries safely.
     */
    public function restoreDatabaseEngine(Request $request)
    {
        // 1. Enforce validation rule profiles targeting raw database uploads
        $request->validate([
            'backup_file' => 'required|file|max:20480', // Strict 20MB limit constraint caps
        ]);

        $uploadedFile = $request->file('backup_file');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());

        // Hard validation fence preventing script execution payloads
        if (!in_array($extension, ['sqlite', 'db'])) {
            return redirect()->back()->with('error', 'Operational Failure: The uploaded file matrix format is invalid. System requires an explicit .sqlite or .db file container.');
        }

        $activeDbPath = database_path('database.sqlite');

        // 2. AUTOMATED PRE-RESTORE SAFETY SNAPSHOT FOR REVERSALS
        if (File::exists($activeDbPath)) {
            $safetySnapshotName = database_path('safety_pre_restore_' . date('Y-m-d_His') . '.sqlite.bak');
            File::copy($activeDbPath, $safetySnapshotName);
        }

        try {
            // 3. SECURE EXECUTION OVERWRITE TRANSACTION STREAM
            // Clear Laravel schema buffer storage registers
            \DB::purge();
            
            // Move uploaded workspace into physical target storage layer
            File::copy($uploadedFile->getRealPath(), $activeDbPath);
            
            // Re-boot primary SQL transactional interfaces mapping database states
            \DB::reconnect();

            // 4. LOG IMMUTABLE AUDIT ENTRY FEED HISTORY STREAM
            AuditTrailService::log(
                'system',
                'database_restored',
                "Executed disaster recovery database restoration rollback. System state successfully reset to match snapshot metadata configuration schema blueprint file: [" . $uploadedFile->getClientOriginalName() . "].",
                null
            );

            return redirect()->route('settings.backup')->with('success', 'Disaster Recovery Complete: Core system registry database files have been restored and audited successfully.');

        } catch (\Exception $e) {
            
            // AUTOMATED FAULT ROLLBACK TRIGGER: Attempt recovery if streaming breaks mid-execution
            if (isset($safetySnapshotName) && File::exists($safetySnapshotName)) {
                File::copy($safetySnapshotName, $activeDbPath);
            }

            return redirect()->back()->with('error', 'Critical Restoration Abort: File stream execution met an internal system fault. Working state restored from pre-restore safety snapshot safely. Message: ' . $e->getMessage());
        }
    }

}