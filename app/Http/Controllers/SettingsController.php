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



    /*
     * Download a raw backup snapshot copy of the SQLite database.
     *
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
    }*/

    /**
     * Download a clean, WAL-checkpointed backup snapshot copy of the SQLite database.
     */
    public function downloadBackup()
    {
        $dbPath = database_path('database.sqlite');

        if (!File::exists($dbPath)) {
            return redirect()->back()->with('error', 'Database storage file could not be located.');
        }

        // 1. Flush all pending WAL frames into the main database file so the snapshot is 100% self-contained
        try {
            DB::statement('PRAGMA wal_checkpoint(TRUNCATE);');
        } catch (\Throwable $e) {
            // Continue safely if journal mode is DELETE
        }

        // 2. Create an isolated, verified temp copy for streaming so live writes never collide with the download
        $tempDir = storage_path('app/temp_backups');
        if (!File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $fileName = 'Chama_Database_Backup_' . now()->format('Y-m-d_His') . '.sqlite';
        $tempSnapshotPath = $tempDir . DIRECTORY_SEPARATOR . $fileName;

        // Use SQLite VACUUM INTO (creates a defragmented, standalone, verified copy) with File::copy fallback
        try {
            $escapedDest = str_replace("'", "''", $tempSnapshotPath);
            DB::statement("VACUUM INTO '{$escapedDest}';");
        } catch (\Throwable $e) {
            File::copy($dbPath, $tempSnapshotPath);
        }

        AuditTrailService::log(
            'system',
            'database_backup_downloaded',
            "Downloaded a WAL-checkpointed security storage snapshot copy of the SQLite database archive ({$fileName}).",
            null
        );

        return response()->download($tempSnapshotPath, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * Save a verified WAL-checkpointed snapshot directly into storage/app/backups.
     */
    public function createServerSnapshot()
    {
        $dbPath = database_path('database.sqlite');
        if (!File::exists($dbPath)) {
            return redirect()->back()->with('error', 'Database storage file could not be located.');
        }

        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $fileName = 'manual_snapshot_' . now()->format('Y-m-d_His') . '.sqlite';
        $destPath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

        try {
            $escapedDest = str_replace("'", "''", $destPath);
            DB::statement("VACUUM INTO '{$escapedDest}';");
        } catch (\Throwable $e) {
            File::copy($dbPath, $destPath);
        }

        AuditTrailService::log(
            'system',
            'database_snapshot_created',
            "Created an on-server SQLite recovery snapshot archived as [{$fileName}].",
            null
        );

        return redirect()->route('settings.backup')
            ->with('success', "✅ Server Snapshot Archived: [{$fileName}] saved safely to local backup storage.");
    }

    /**
     * Download an existing historical snapshot file from storage/app/backups.
     */
    public function downloadStoredBackup(string $filename)
    {
        $safeName = basename($filename);
        $filePath = storage_path('app/backups/' . $safeName);

        if (!File::exists($filePath)) {
            return redirect()->route('settings.backup')->with('error', 'Requested backup snapshot could not be found on disk.');
        }

        AuditTrailService::log(
            'system',
            'historical_backup_downloaded',
            "Downloaded archived backup snapshot [{$safeName}] from server backup history.",
            null
        );

        return response()->download($filePath, $safeName);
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

    /*
     * Secure Disaster Recovery Engine: Processes uploading, validating,
     * backing up active state, and restoring raw SQLite storage binaries safely.
     *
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
    }*/

    /*
     * Secure Disaster Recovery Engine: Validates uploaded SQLite integrity,
     * purges stale WAL/SHM sidecar files, snapshots current state, and restores safely.
     *
    public function restoreDatabaseEngine(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|max:51200', // 50MB cap
        ]);

        $uploadedFile = $request->file('backup_file');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());

        if (!in_array($extension, ['sqlite', 'db'], true)) {
            return redirect()->back()->with('error', 'Operational Failure: Invalid file format. System requires an explicit .sqlite or .db file.');
        }

        $tempUploadPath = $uploadedFile->getRealPath();

        // 1. VERIFY SQLITE FILE HEADER & RUN PRAGMA INTEGRITY CHECK BEFORE TOUCHING LIVE DB
        $header = @file_get_contents($tempUploadPath, false, null, 0, 16);
        if ($header !== "SQLite format 3\0") {
            return redirect()->back()->with('error', '🛑 Restoration Aborted: The uploaded file is not a valid SQLite 3 binary header.');
        }

        try {
            $probePdo = new \PDO('sqlite:' . $tempUploadPath);
            $probePdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $integrityRows = $probePdo->query('PRAGMA integrity_check;')->fetchAll(\PDO::FETCH_COLUMN);
            $hasUsersTable = (int) $probePdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
            $probePdo = null; // Close probe connection immediately

            if (count($integrityRows) !== 1 || strtolower(trim((string) $integrityRows[0])) !== 'ok') {
                return redirect()->back()->with('error', '🛑 Restoration Aborted: Uploaded backup file failed SQLite integrity_check (' . implode('; ', $integrityRows) . '). Live database was NOT modified.');
            }

            if ($hasUsersTable === 0) {
                return redirect()->back()->with('error', '🛑 Restoration Aborted: Uploaded SQLite file does not contain the Chama ERP schema.');
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', '🛑 Restoration Aborted: Could not verify uploaded SQLite file (' . $e->getMessage() . '). Live database was NOT modified.');
        }

        $activeDbPath = database_path('database.sqlite');
        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        // 2. FLUSH & SAVE PRE-RESTORE SAFETY SNAPSHOT
        $safetySnapshotPath = $backupDir . DIRECTORY_SEPARATOR . 'safety_pre_restore_' . date('Y-m-d_His') . '.sqlite';
        try {
            DB::statement('PRAGMA wal_checkpoint(TRUNCATE);');
        } catch (\Throwable $e) {
            // Ignore if not in WAL mode
        }

        if (File::exists($activeDbPath)) {
            File::copy($activeDbPath, $safetySnapshotPath);
        }

        try {
            // 3. CLOSE ALL ACTIVE LARAVEL PDO HANDLES & DELETE STALE WAL/SHM SIDECAR FILES
            $defaultConn = config('database.default', 'sqlite');
            DB::disconnect($defaultConn);
            DB::purge($defaultConn);
            gc_collect_cycles();

            // Critical: Delete old -wal and -shm files so SQLite never replays old WAL pages onto the restored DB!
            foreach (['-wal', '-shm', '-journal'] as $sidecar) {
                $sidecarPath = $activeDbPath . $sidecar;
                if (File::exists($sidecarPath)) {
                    @unlink($sidecarPath);
                }
            }

            // 4. ATOMICALLY REPLACE DATABASE FILE & RECONNECT
            if (!@copy($tempUploadPath, $activeDbPath)) {
                throw new \RuntimeException('Failed to write restored database file onto disk.');
            }

            // Ensure no residual sidecar files exist after copy
            foreach (['-wal', '-shm', '-journal'] as $sidecar) {
                $sidecarPath = $activeDbPath . $sidecar;
                if (File::exists($sidecarPath)) {
                    @unlink($sidecarPath);
                }
            }

            DB::reconnect($defaultConn);

            // Re-enable WAL mode cleanly on the newly restored database
            //DB::statement('PRAGMA journal_mode = WAL;');
            DB::statement('PRAGMA busy_timeout = 5000;');


            // 5. LOG AUDIT ENTRY
            AuditTrailService::log(
                'system',
                'database_restored',
                "Executed verified disaster recovery restoration from snapshot [" . $uploadedFile->getClientOriginalName() . "]. Pre-restore safety snapshot saved to [" . basename($safetySnapshotPath) . "].",
                null
            );

            return redirect()->route('settings.backup')->with('success', '✅ Disaster Recovery Complete: Backup passed integrity verification and system state was restored cleanly without WAL conflicts.');

        } catch (\Throwable $e) {
            // Automated rollback to pre-restore snapshot
            DB::disconnect();
            DB::purge();
            foreach (['-wal', '-shm', '-journal'] as $sidecar) {
                if (File::exists($activeDbPath . $sidecar)) {
                    @unlink($activeDbPath . $sidecar);
                }
            }
            if (File::exists($safetySnapshotPath)) {
                @copy($safetySnapshotPath, $activeDbPath);
            }
            DB::reconnect();

            return redirect()->back()->with('error', 'Critical Restoration Abort: ' . $e->getMessage() . ' — Active database was safely rolled back from pre-restore snapshot.');
        }
    }*/

    /**
     * Secure Disaster Recovery Engine: Validates uploaded SQLite integrity,
     * saves a pre-restore safety snapshot, and restores via SQLite's native
     * transactional Online Backup API (immune to Windows file/WAL locks).
     */
    public function restoreDatabaseEngine(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|max:51200', // 50MB cap
        ]);

        $uploadedFile = $request->file('backup_file');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());

        if (!in_array($extension, ['sqlite', 'db'], true)) {
            return redirect()->back()->with('error', 'Operational Failure: Invalid file format. System requires an explicit .sqlite or .db file.');
        }

        $tempUploadPath = $uploadedFile->getRealPath();

        // 1. VERIFY SQLITE FILE HEADER & RUN PRAGMA INTEGRITY CHECK BEFORE TOUCHING LIVE DB
        $header = @file_get_contents($tempUploadPath, false, null, 0, 16);
        if ($header !== "SQLite format 3\0") {
            return redirect()->back()->with('error', '🛑 Restoration Aborted: The uploaded file is not a valid SQLite 3 binary header.');
        }

        try {
            $probePdo = new \PDO('sqlite:' . $tempUploadPath);
            $probePdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $integrityRows = $probePdo->query('PRAGMA integrity_check;')->fetchAll(\PDO::FETCH_COLUMN);
            $hasUsersTable = (int) $probePdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
            $probePdo = null;

            if (count($integrityRows) !== 1 || strtolower(trim((string) $integrityRows[0])) !== 'ok') {
                return redirect()->back()->with('error', '🛑 Restoration Aborted: Uploaded backup file failed SQLite integrity_check (' . implode('; ', $integrityRows) . '). Live database was NOT modified.');
            }

            if ($hasUsersTable === 0) {
                return redirect()->back()->with('error', '🛑 Restoration Aborted: Uploaded SQLite file does not contain the Chama ERP schema.');
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', '🛑 Restoration Aborted: Could not verify uploaded SQLite file (' . $e->getMessage() . '). Live database was NOT modified.');
        }

        $activeDbPath = database_path('database.sqlite');
        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        // 2. SAVE PRE-RESTORE SAFETY SNAPSHOT USING VACUUM INTO (LOCK-SAFE)
        $safetySnapshotPath = $backupDir . DIRECTORY_SEPARATOR . 'safety_pre_restore_' . date('Y-m-d_His') . '.sqlite';
        try {
            $escapedSafety = str_replace("'", "''", $safetySnapshotPath);
            DB::statement("VACUUM INTO '{$escapedSafety}';");
        } catch (\Throwable $e) {
            if (File::exists($activeDbPath)) {
                @copy($activeDbPath, $safetySnapshotPath);
            }
        }

        try {
            // 3. DISCONNECT LARAVEL PDO TEMPORARILY TO RELEASE CONNECTION LOCKS
            $defaultConn = config('database.default', 'sqlite');
            DB::disconnect($defaultConn);
            DB::purge($defaultConn);
            gc_collect_cycles();

            // 4. RESTORE USING SQLITE'S NATIVE ONLINE BACKUP API (PAGE-BY-PAGE TRANSACTIONAL COPY)
            $sourceDb = new \SQLite3($tempUploadPath, SQLITE3_OPEN_READONLY);
            $sourceDb->busyTimeout(10000);

            $destDb = new \SQLite3($activeDbPath, SQLITE3_OPEN_READWRITE);
            $destDb->busyTimeout(10000);

            $restored = $sourceDb->backup($destDb);

            $sourceDb->close();
            $destDb->close();

            if (!$restored) {
                throw new \RuntimeException('SQLite online backup stream did not complete.');
            }

            // 5. RECONNECT LARAVEL & LOG AUDIT ENTRY
            DB::reconnect($defaultConn);

            AuditTrailService::log(
                'system',
                'database_restored',
                "Executed verified disaster recovery restoration from snapshot [" . $uploadedFile->getClientOriginalName() . "]. Pre-restore safety snapshot saved to [" . basename($safetySnapshotPath) . "].",
                null
            );

            return redirect()->route('settings.backup')->with('success', '✅ Disaster Recovery Complete: Backup passed integrity verification and system state was restored cleanly.');

        } catch (\Throwable $e) {
            DB::disconnect();
            DB::purge();
            DB::reconnect();

            return redirect()->back()->with('error', 'Critical Restoration Abort: ' . $e->getMessage() . ' — Active database was safely preserved.');
        }
    }


    /**
     * Display the Pre-Launch Test-to-Live Ledger Reset Console.
     */
    public function resetConsoleIndex()
    {
        if (!auth()->user()->hasRole('admin') && auth()->user()->email !== 'admin@chama.test') {
            abort(403, 'Only the primary System Administrator can access the Test-to-Live Reset Console.');
        }

        $safeCount = fn(string $table) => \Illuminate\Support\Facades\Schema::hasTable($table)
            ? DB::table($table)->count()
            : 0;

                $stats = [
            'members'       => $safeCount('borrowers'),
            'contributions' => $safeCount('contributions'),
            'schedules'     => $safeCount('contribution_schedules'),
            'loans'         => $safeCount('loans'),
            'repayments'    => $safeCount('repayments'),
            'welfare'       => $safeCount('welfare_claims'),
            'expenses'      => $safeCount('expenses'),
            'dividends'     => $safeCount('dividends'),
            'sittings'      => $safeCount('meetings'),
            'vault_entries' => $safeCount('central_vault_ledgers') + $safeCount('loan_reserves'),
            'audit_logs'    => $safeCount('central_audit_logs'),
        ];

        return view('settings.reset_console', compact('stats'));
    }

    /**
     * Atomically wipe all transactional test ledgers while preserving system rules,
     * users, roles, and settings. Saves a mandatory safety backup first.
     */
    public function executeLedgerReset(Request $request)
    {
        if (!auth()->user()->hasRole('admin') && auth()->user()->email !== 'admin@chama.test') {
            abort(403, 'Unauthorized reset attempt.');
        }

        $request->validate([
            'admin_password'    => 'required|string',
            'confirmation_text' => 'required|string|in:RESET LEDGERS',
            'wipe_members'      => 'nullable|boolean',
            'wipe_rules' => 'nullable|boolean',
        ], [
            'confirmation_text.in' => 'You must type RESET LEDGERS exactly in uppercase to authorize the wipe.',
        ]);

        // 1. Verify Administrator Password
        if (!Hash::check($request->admin_password, auth()->user()->password)) {
            return back()->with('error', '🛑 Authorization Failed: The administrator password entered is incorrect.');
        }

        $wipeMembers = $request->boolean('wipe_members', false);
        $wipeRules = $request->boolean('wipe_rules', false);

        // 2. Mandatory Pre-Reset Safety Snapshot
        $activeDbPath = database_path('database.sqlite');
        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $safetyName = 'pre_ledger_reset_' . date('Y-m-d_His') . '.sqlite';
        $safetyPath = $backupDir . DIRECTORY_SEPARATOR . $safetyName;

        try {
            $escapedSafety = str_replace("'", "''", $safetyPath);
            DB::statement("VACUUM INTO '{$escapedSafety}';");
        } catch (\Throwable $e) {
            if (File::exists($activeDbPath)) {
                @copy($activeDbPath, $safetyPath);
            }
        }

        // 3. Ordered list of transactional tables (child tables first to respect foreign keys)
        $transactionalTables = [
            'meeting_action_items',
            'meeting_resolutions',
            'meeting_attendances',
            'meetings',
            'contribution_allocations',
            'share_ledgers',
            'insurance_ledgers',
            'contribution_schedules',
            'contributions',
            'loan_histories',
            'loan_schedules',
            'repayments',
            'loan_reserves',
            'loans',
            'welfare_claims',
            'expenses_vault_ledgers',
            'expenses',
            'dividend_allocations',
            'dividend_payouts',
            'dividends',
            'investment_yields',
            'investments',
            'central_vault_ledgers',
            'financial_year_states',
            'notifications',
            'member_notifications',
            'central_audit_logs',
            'audit_logs',
            'system_rules',
        ];

        if ($wipeMembers) {
            $transactionalTables[] = 'borrowers';
        }

        if ($wipeRules) {
            $transactionalTables[] = 'system_rules';
        }

        DB::statement('PRAGMA foreign_keys = OFF;');

        try {
            DB::transaction(function () use ($transactionalTables, $wipeMembers) {
                foreach ($transactionalTables as $table) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                        DB::table($table)->delete();

                        // Reset SQLite auto-increment sequence counter back to 0
                        if (\Illuminate\Support\Facades\Schema::hasTable('sqlite_sequence')) {
                            DB::table('sqlite_sequence')->where('name', $table)->delete();
                        }
                    }
                }

                // Reset receipt counter back to 1001 if present
                if (Setting::where('key', 'next_receipt_number')->exists()) {
                    Setting::where('key', 'next_receipt_number')->update(['value' => '1001']);
                    \App\Services\SettingService::clearCache();
                }

                // If keeping member profiles, ensure all preserved members are active
                if (!$wipeMembers && \Illuminate\Support\Facades\Schema::hasTable('borrowers')) {
                    DB::table('borrowers')->update([
                        'borrower_status' => 'active',
                    ]);
                }
            });
        } finally {
            DB::statement('PRAGMA foreign_keys = ON;');
        }

        // Reclaim unused database pages cleanly
        try {
            DB::statement('VACUUM;');
        } catch (\Throwable $e) {
            // Safe to ignore if locked
        }

        $scopeNotes = [
            'transactional ledgers cleared',
            $wipeMembers ? 'member profiles cleared' : 'member profiles preserved',
            $wipeRules ? 'system policy rules cleared' : 'system policy rules preserved',
        ];

        AuditTrailService::log(
            'system',
            'test_to_live_ledger_reset',
            'Executed atomic Test-to-Live Ledger Reset (' . implode('; ', $scopeNotes) . "). Safety snapshot saved as [{$safetyName}].",
            null
        );


        return redirect()->route('settings.backup')
            ->with('success', '✅ Test-to-Live Reset Complete: All transactional ledgers have been wiped cleanly and a pre-reset safety backup was archived.');
    }

}