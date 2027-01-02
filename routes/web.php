<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ContributionController;    
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RepaymentController;
use App\Http\Controllers\InsuranceLedgerController;
use App\Http\Controllers\ShareLedgerController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SystemRuleController;
use App\Http\Controllers\WelfareClaimController;
use App\Http\Controllers\GovernanceController;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Public & Health Utility Routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () { return view('welcome'); });
Route::get('/ping', function () { return 'pong'; });
Route::get('/test', function () { return 'working'; });

Route::get('/health', function () {
    DB::connection()->getPdo();
    return response()->json(['status' => 'ok']);
});

/*
|--------------------------------------------------------------------------
| Authenticated ERP Application System
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | 1. Dashboard Landing
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | 2. Members Management Workspace (ORDER FIX: Static rules placed first!)
    |--------------------------------------------------------------------------
    */
    Route::get('/borrowers/master-register', [BorrowerController::class, 'masterRegister'])->name('borrowers.master_register');
    Route::get('/borrowers/credit-rankings', [BorrowerController::class, 'rankings'])->name('borrowers.rankings');
    Route::get('/borrowers/export/pdf', [BorrowerController::class, 'downloadMembersPdf'])->name('borrowers.export.pdf');

    Route::get('/borrowers/import/template', [BorrowerController::class, 'downloadImportTemplate'])->name('borrowers.import.template');
    Route::post('/borrowers/import', [BorrowerController::class, 'importCsv'])->name('borrowers.import');

    Route::get('/borrowers/{id}/exit-preview', [App\Http\Controllers\MemberExitController::class, 'preview'])->name('borrowers.exit.preview');
    Route::post('/borrowers/{id}/exit-confirm', [App\Http\Controllers\MemberExitController::class, 'processExit'])->name('borrowers.exit.confirm');
    Route::get('/borrowers/{id}/exit-pdf', [\App\Http\Controllers\MemberExitController::class, 'downloadCertificatePdf'])->name('borrowers.exit.pdf');

    // 🔍 Button 1 Endpoint: Initial Account Balance Metric Breakdown Sheet
    Route::get('/borrowers/{id}/exit-preview', [\App\Http\Controllers\MemberExitController::class, 'preview'])->name('borrowers.exit.preview');
    
    // 📋 Button 2 Endpoint: Comprehensive Settlement Balance Sheet Voucher
    Route::get('/borrowers/{id}/exit-voucher', [\App\Http\Controllers\MemberExitController::class, 'voucher'])->name('borrowers.exit.voucher');
    
    // Execution confirmation engine path links
    Route::post('/borrowers/{id}/exit-confirm', [\App\Http\Controllers\MemberExitController::class, 'processExit'])->name('borrowers.exit.confirm');

    // Primary Resource endpoints restricted by Spatie roles
    Route::resource('borrowers', BorrowerController::class)->middleware('role:admin|secretary');

    /*
    |--------------------------------------------------------------------------
    | 3. Contributions Engine
    |--------------------------------------------------------------------------
    */
    Route::get('/contributions/{contribution}/receipt', [ContributionController::class, 'receipt'])->name('contributions.receipt');
    Route::get('/contributions/{id}/receipt', [ContributionController::class, 'receipt'])->name('contributions.receipt')->middleware(['auth']);
    Route::get('/contributions/schedules', [ContributionController::class, 'schedules'])->name('contributions.schedules');
    Route::get('/contributions/arrears', [ContributionController::class, 'arrearsDashboard'])->name('contributions.arrears');
    Route::get('/contributions/ledger', [ContributionController::class, 'ledger'])->name('contributions.ledger');

    Route::get('/contributions/{id}/edit', [ContributionController::class, 'edit'])->name('contributions.edit');
    Route::put('/contributions/{id}/update', [ContributionController::class, 'update'])->name('contributions.update');
    Route::post('/contributions/{id}/reverse', [ContributionController::class, 'reverseContribution'])->name('contributions.reverse');

    //Route::get('/contributions/member/{borrower}/statement', [ContributionController::class, 'memberStatement'])->name('contributions.member.statement');
    
    Route::get('/member-statements', [ContributionController::class, 'memberStatementUi'])->name('member.statements.index');
    Route::get('/contributions/member/{borrower}/statement', [ContributionController::class, 'memberStatement'])->name('contributions.member.statement');

    // --- YEARLY CONTRIBUTION MATRIX REPORT ENDPOINTS ---
    Route::get('/contributions/yearly-summary', [\App\Http\Controllers\ContributionController::class, 'yearlySummaryReport'])->name('contributions.yearly_summary');
    Route::get('/contributions/yearly-summary/excel', [\App\Http\Controllers\ContributionController::class, 'exportYearlySummaryExcel'])->name('contributions.yearly_summary.excel');
    Route::get('/contributions/yearly-summary/pdf', [\App\Http\Controllers\ContributionController::class, 'exportYearlySummaryPdf'])->name('contributions.yearly_summary.pdf');

    // Spreadsheet Extraction endpoints
    Route::get('/contributions/export/excel', [ContributionController::class, 'exportExcel'])->name('contributions.export.excel');
    Route::get('/contributions/export/styled-excel', [ContributionController::class, 'exportStyledExcel'])->name('contributions.export.styled');
    Route::get('/contributions/export/pdf', [ContributionController::class, 'exportPdf'])->name('contributions.export.pdf');
    Route::get('/contributions/reports/treasurer', [ContributionController::class, 'treasurerReport'])->name('contributions.treasurer');
    Route::get('/contributions/reports/audit', [ContributionController::class, 'auditExport'])->name('contributions.audit');
    Route::get('/contributions/schedules/export/pdf', [ContributionController::class, 'downloadSchedulesPdf'])->name('schedules.export.pdf');
    Route::get('/contributions/analytics', [ContributionController::class, 'analytics'])->name('contributions.analytics');

    Route::get('/contributions/export/arrears-excel', [ContributionController::class, 'exportArrearsExcel'])->name('contributions.arrears.excel');
    Route::get('/contributions/export/arrears-pdf', [ContributionController::class, 'exportArrearsPdf'])->name('contributions.arrears.pdf');
    
    Route::get('/contributions/import/template', [ContributionController::class, 'downloadImportTemplate'])->name('contributions.import.template');
    Route::post('/contributions/import', [ContributionController::class, 'importCsv'])->name('contributions.import');

    // 🚀 FIXED: Enforce middleware layers globally across the baseline Resource generator block
    Route::resource('contributions', ContributionController::class)->middleware(['role:admin|treasurer', 'block.inactive.member']);

    /*
    |--------------------------------------------------------------------------
    | 4. Loans Lifecycle Workspace
    |--------------------------------------------------------------------------
    */
    // New Landing Sub-Desk Redirections
    Route::get('/loans/list', [LoanController::class, 'listRegister'])->name('loans.list');
    Route::get('/loans/arrears', [LoanController::class, 'arrearsDesk'])->name('loans.arrears');
    Route::get('/loans/repayments', [LoanController::class, 'repaymentsDesk'])->name('loans.repayments');

    Route::get('/loans/export/excel', [LoanController::class, 'exportMasterLoans'])->name('loans.export.excel');
    Route::get('/loans/export/pdf', [LoanController::class, 'downloadLoansPdf'])->name('loans.export.pdf');

    // EXPORTABLE MASTER LOANS LEDGER PATHS
    Route::get('/financials/loans/master-ledger', [LoanController::class, 'masterLedgerReport'])->name('loans.master_ledger_report');
    Route::get('/financials/contributions/master-ledger', [ContributionController::class, 'masterLedgerReport'])->name('contributions.master_ledger_report');

    // UNIFIED MASTER CONTRIBUTIONS LEDGER FILTERS & EXPORT TIMELINES
    Route::get('/financials/contributions/export-excel', [ContributionController::class, 'exportMasterLedgerExcel'])->name('contributions.export_ledger_excel');
    Route::get('/financials/contributions/export-pdf', [ContributionController::class, 'exportMasterLedgerPdf'])->name('contributions.export_ledger_pdf');

    Route::get('/financials/dividends', [\App\Http\Controllers\DividendController::class, 'index'])->name('dividends.index');
    Route::post('/financials/dividends/disburse', [\App\Http\Controllers\DividendController::class, 'store'])->name('dividends.store');
    Route::get('/financials/dividends/{id}', [\App\Http\Controllers\DividendController::class, 'show'])->name('dividends.show');

    Route::get('/financials/dividends/{id}/export-excel', [\App\Http\Controllers\DividendController::class, 'exportExcel'])->name('dividends.export.excel');
    Route::get('/financials/dividends/{id}/export-pdf', [\App\Http\Controllers\DividendController::class, 'exportPdf'])->name('dividends.export.pdf');

    Route::get('/financials/expenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
    //Route::post('/financials/expenses/store', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
    Route::post('/financials/expenses/store', [\App\Http\Controllers\ExpenseController::class, 'store']) ->name('expenses.store') ->middleware(['block.locked.year']);
    Route::delete('/financials/expenses/{id}', [\App\Http\Controllers\ExpenseController::class, 'destroy'])->name('expenses.destroy');

    Route::get('/financials/expenses/export-excel', [\App\Http\Controllers\ExpenseController::class, 'exportExcel'])->name('expenses.export.excel');
    Route::get('/financials/expenses/export-pdf', [\App\Http\Controllers\ExpenseController::class, 'exportPdf'])->name('expenses.export.pdf');
    
    Route::get('/year-end-closing', [\App\Http\Controllers\FinancialYearStateController::class, 'index'])->name('financials.year_close.index');
    Route::post('/year-end-closing/lock', [\App\Http\Controllers\FinancialYearStateController::class, 'store'])->name('financials.year_close.lock');

    Route::get('/loans/export/arrears', [LoanController::class, 'exportArrears'])->name('loans.export.arrears');
    Route::get('/loans/export/repayments', [LoanController::class, 'exportRepaymentsHistory'])->name('loans.export.repayments');
    Route::get('/loans/export/repayments-pdf', [LoanController::class, 'downloadRepaymentsPdf'])->name('loans.export.repayments_pdf');

    Route::get('/repayments/create', [RepaymentController::class, 'create'])->name('repayments.create');
    Route::get('/repayments/{id}', [RepaymentController::class, 'show'])->name('repayments.show');
    Route::resource('repayments', RepaymentController::class)->except(['create', 'show']);
    Route::get('/repayments/{id}/master-receipt', [RepaymentController::class, 'masterReceipt'])->name('repayments.master_receipt');
    Route::get('/loans/{id}/schedule-view', [RepaymentController::class, 'loanScheduleTimeline'])->name('loans.schedule_view');

    Route::get('/repayments/{id}', [RepaymentController::class, 'show'])->name('repayments.show');
    Route::get('/repayments/{id}/receipt', [RepaymentController::class, 'receipt'])->name('repayments.receipt');
    Route::resource('repayments', RepaymentController::class);
    
    // Core Workflow Approvals
    Route::get('/loans/{loan}/schedule', [LoanController::class, 'schedule'])->name('loans.schedule');
    Route::patch('/loans/{id}/approve', [LoanController::class, 'approve'])->name('loans.approve');
    Route::patch('/loans/{id}/reject', [LoanController::class, 'reject'])->name('loans.reject');
    Route::patch('/loans/{id}/disburse', [LoanController::class, 'disburse'])->name('loans.disburse');
    Route::post('/loans/{id}/reverse', [LoanController::class, 'reverseLoan'])->name('loans.reverse')->middleware('role:admin|treasurer');

    
    // 🚀 FIXED: Enforce middleware layers globally across the baseline Resource generator block
    Route::resource('loans', LoanController::class)->middleware(['role:admin|treasurer', 'block.inactive.member']);

        /*
    |--------------------------------------------------------------------------
    | 5. Financials Control Hub (Unified Namespace Prefix)
    |--------------------------------------------------------------------------
    */
    Route::prefix('financials')->group(function () {
        
        // Point link straight to your updated LedgerController financialsIndex method to compute audit rows
        Route::get('/', [LedgerController::class, 'financialsIndex'])->name('financials.index');

        Route::get('/reconciliation-pdf', [LedgerController::class, 'exportReconciliationPdf'])->name('financials.reconciliation_pdf');
        
        // Ledger Sub-desks Workspace
        Route::get('/ledger-hub', [LedgerController::class, 'index'])->name('ledger.index');
        Route::get('/ledger-hub/export/excel', [LedgerController::class, 'exportLedgerExcel'])->name('ledger.export.excel');
        Route::get('/ledger-hub/export/pdf', [LedgerController::class, 'exportLedgerPdf'])->name('ledger.export.pdf');

        // LOAN FUNDING RESERVE DISPATCH CHANNELS
        Route::get('/ledger/loan-reserve', [LedgerController::class, 'loanReserveIndex'])->name('ledger.loan_reserve');
        // INTERNAL CENTRAL VAULT -> SUB-VAULT TRANSFER CHANNEL
        //Route::post('/vault-transfer', [LedgerController::class, 'transferVaultFunds'])->name('financials.vault_transfer');

        // VAULT MANAGEMENT & INTER-VAULT MOVEMENT DESK
        Route::get('/vault-management', [LedgerController::class, 'vaultManagementIndex'])->name('financials.vault_management');
        Route::post('/vault-transfer', [LedgerController::class, 'transferVaultFunds'])->name('financials.vault_transfer');

        Route::get('/vault-management/export-pdf', [LedgerController::class, 'exportVaultManagementPdf'])->name('financials.vault_management.pdf');
        Route::get('/vault-management/export-excel', [LedgerController::class, 'exportVaultManagementExcel'])->name('financials.vault_management.excel');

        Route::post('/ledger/loan-reserve/inject', [LedgerController::class, 'injectReserveCapital'])->name('ledger.loan_reserve.inject');
        Route::get('/ledger/loan-reserve/export', [LedgerController::class, 'exportLoanReserve'])->name('ledger.loan_reserve.export')->middleware(['auth']);

        Route::get('/insurance-ledger', [InsuranceLedgerController::class, 'index'])->name('insurance.ledger');
        Route::get('/shares-ledger', [ShareLedgerController::class, 'index'])->name('shares.ledger');
        
        
        // --- F. WELFARE ACTIONS DESK (CORRECT RECOGNITION GATES) ---
        // Allow the Secretary to view and vet the files
        Route::get('/welfare-claims', [WelfareClaimController::class, 'index'])->name('welfare.index');
        Route::get('/welfare-claims/{id}/review', [WelfareClaimController::class, 'review'])->name('welfare.review');
        Route::get('/welfare-claims/{id}/receipt', [WelfareClaimController::class, 'receipt'])->name('welfare.receipt');
        Route::post('/welfare-claims', [WelfareClaimController::class, 'store'])->name('welfare.store');

        // RESTRICT ACTIONS: If ONLY Admin/Treasurer should approve payouts, split the decision route like this:
        Route::post('/welfare-claims/{id}/decide', [WelfareClaimController::class, 'decide'])
            ->name('welfare.decide')
            ->middleware('role:admin|treasurer'); // Secretary can vet, but cannot click Approve/Reject to release funds


        // 🏦 LOAN RESERVE POOL CAPITAL DRAWDOWN ROUTE PORTALS
        Route::get('/loan-reserve/drawdown', [LedgerController::class, 'reserveDrawdownForm'])->name('ledger.loan_reserve.drawdown');
        Route::post('/loan-reserve/drawdown/store', [LedgerController::class, 'storeReserveDrawdown'])->name('ledger.loan_reserve.drawdown_store');

        // 🚀 KEEP ONLY THIS LINE HERE (Financial Stream) [source: 2]
        Route::get('/audit-logs', [SettingsController::class, 'financialAuditIndex'])->name('audit.logs');

    });

    /*
    |--------------------------------------------------------------------------
    | Collective Group Investments Desk Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('financials/investments')->group(function () {
    Route::get('/', [App\Http\Controllers\InvestmentController::class, 'index'])->name('investments.index');
    Route::get('/create', [App\Http\Controllers\InvestmentController::class, 'create'])->name('investments.create')->middleware('role:admin|treasurer');
    Route::post('/store', [App\Http\Controllers\InvestmentController::class, 'store'])->name('investments.store')->middleware('role:admin|treasurer');
    Route::get('/{id}', [App\Http\Controllers\InvestmentController::class, 'show'])->name('investments.show');
    
    // Revenue generation inject back route links
    Route::post('/{id}/yield-return', [App\Http\Controllers\InvestmentController::class, 'recordYield'])->name('investments.yield_return')->middleware('role:admin|treasurer');
    
    });


    /*
    |--------------------------------------------------------------------------
    | 6. Analytics Reports Desk
    |--------------------------------------------------------------------------
    */
    
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/excel', [\App\Http\Controllers\ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/reports/export/pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.export.pdf');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('role:admin|treasurer');

        /*
    |--------------------------------------------------------------------------
    | 6B. Governance, Sittings & Resolutions Desk
    |--------------------------------------------------------------------------
    */
    Route::prefix('governance')
        ->name('governance.')
        ->middleware('role:admin|secretary|treasurer|auditor')
        ->group(function () {
            // Read-Only Command Hub & Fines Ledger -> All 4 Governance Roles
            Route::get('/', [\App\Http\Controllers\GovernanceController::class, 'index'])->name('index');
            Route::get('/fines-ledger', [\App\Http\Controllers\GovernanceController::class, 'finesLedger'])->name('fines.index');
            Route::get('/action-items', [\App\Http\Controllers\GovernanceController::class, 'actionItemsLedger'])->name('actions.index');

            // Create / Edit / Minutes / Roll Call / Finalize -> Admin & Secretary Only
            Route::middleware('role:admin|secretary')->group(function () {
                Route::get('/create', [\App\Http\Controllers\GovernanceController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\GovernanceController::class, 'store'])->name('store');
                Route::get('/{meeting}/edit', [\App\Http\Controllers\GovernanceController::class, 'edit'])->name('edit');
                Route::put('/{meeting}', [\App\Http\Controllers\GovernanceController::class, 'update'])->name('update');
                Route::delete('/{meeting}', [\App\Http\Controllers\GovernanceController::class, 'destroy'])->name('destroy');

                Route::post('/{meeting}/attendance', [\App\Http\Controllers\GovernanceController::class, 'saveAttendance'])->name('attendance.save');
                Route::post('/{meeting}/minutes', [\App\Http\Controllers\GovernanceController::class, 'saveMinutes'])->name('minutes.save');
                Route::post('/{meeting}/resolutions', [\App\Http\Controllers\GovernanceController::class, 'storeResolution'])->name('resolutions.store');
                Route::patch('/resolutions/{resolution}/outcome', [\App\Http\Controllers\GovernanceController::class, 'updateResolutionOutcome'])->name('resolutions.outcome');
                Route::delete('/resolutions/{resolution}', [\App\Http\Controllers\GovernanceController::class, 'destroyResolution'])->name('resolutions.destroy');

                Route::post('/{meeting}/action-items', [\App\Http\Controllers\GovernanceController::class, 'storeActionItem'])->name('actions.store');
                Route::delete('/action-items/{actionItem}', [\App\Http\Controllers\GovernanceController::class, 'destroyActionItem'])->name('actions.destroy');

                Route::post('/{meeting}/finalize', [\App\Http\Controllers\GovernanceController::class, 'finalizeSitting'])->name('finalize');
            });

            // Action Item Completion Toggle -> Admin, Secretary, or Treasurer
            Route::patch('/action-items/{actionItem}/toggle', [\App\Http\Controllers\GovernanceController::class, 'toggleActionItem'])
                ->name('actions.toggle')
                ->middleware('role:admin|secretary|treasurer');

            // Fine Settlement & Waiver -> Admin & Treasurer Only (Touches Central Vault & Contributions)
            Route::middleware('role:admin|treasurer')->group(function () {
                Route::post('/attendances/{attendance}/settle-fine', [\App\Http\Controllers\GovernanceController::class, 'settleFine'])->name('fines.settle');
                Route::post('/attendances/{attendance}/waive-fine', [\App\Http\Controllers\GovernanceController::class, 'waiveFine'])->name('fines.waive');
            });

            // Read-Only Dossier & Signed PDF Export -> All 4 Governance Roles (Placed after static routes!)
            Route::get('/{meeting}', [\App\Http\Controllers\GovernanceController::class, 'show'])->name('show');
            Route::get('/{meeting}/minutes-pdf', [\App\Http\Controllers\GovernanceController::class, 'exportMinutesPdf'])->name('minutes.pdf');
        });


    /*
    |--------------------------------------------------------------------------
    | 7. System Settings & Configuration Hub
    |--------------------------------------------------------------------------
    */
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/', [SettingsController::class, 'update'])->name('settings.update');

        // SYSTEM STREAM AUDITS LINK: Generates clean
        Route::get('/audit-logs', [SettingsController::class, 'systemAuditIndex'])->name('settings.audit_logs');

        Route::get('/settings/credit-scoring', [SettingsController::class, 'creditScoringIndex'])->name('settings.credit_scoring.index');
        Route::post('/settings/credit-scoring/update', [SettingsController::class, 'updateCreditScoring'])->name('settings.credit_scoring.update');

        //User Profiles Resource Map Endpoints
        Route::get('/users', [SettingsController::class, 'usersDirectory'])->name('settings.users');
        Route::post('/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::put('/users/{id}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/users/{id}', [SettingsController::class, 'destroyUser'])->name('settings.users.destroy');
        
        // New Sub-desks Configuration Links
        //Route::get('/backup', function() { return view('settings.backup'); })->name('settings.backup');
        Route::get('/backup', [SettingsController::class, 'backupIndex'])->name('settings.backup');
        Route::get('/backup/download', [SettingsController::class, 'downloadBackup'])->name('settings.backup.download');
    
        // NEW DISASTER RECOVERY RESTORATION POST NODE
        Route::post('/backup/restore', [SettingsController::class, 'restoreDatabaseEngine'])->name('settings.backup.restore');
        
        Route::post('/backup/snapshot', [SettingsController::class, 'createServerSnapshot'])->name('settings.backup.snapshot');
        Route::get('/backup/file/{filename}', [SettingsController::class, 'downloadStoredBackup'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('settings.backup.download_file');

        Route::get('/backup/reset-console', [SettingsController::class, 'resetConsoleIndex'])
            ->name('settings.backup.reset_console')
            ->middleware('role:admin');
        Route::post('/backup/reset-execute', [SettingsController::class, 'executeLedgerReset'])
            ->name('settings.backup.reset_execute')
            ->middleware('role:admin');

        //Route::get('/users', function() { return view('settings.users'); })->name('settings.users');

        // --- REPORTS MASTER SCRATCH MAPPING ENDPOINTS ---
        Route::get('/reports-master', [SettingsController::class, 'reportsMasterIndex'])->name('settings.reports_master');
        Route::post('/reports-master', [SettingsController::class, 'updateReportsMaster'])->name('settings.reports_master.update');
        //Route::get('/reports-master', function() { return view('settings.reports_master'); })->name('settings.reports_master');
        
        // Policy Rules Management Resource
        //Route::resource('rules', SystemRuleController::class)->except(['show', 'destroy']);
        Route::resource('rules', SystemRuleController::class)->except(['destroy']);

    });

    /*
    |--------------------------------------------------------------------------
    | 8. Standard Profile Account Handlers
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    
    // =========================================================================
    // 👤 SELF-SERVICE MEMBER PORTAL INTERACTIVE PATHWAYS
    // =========================================================================
    Route::prefix('portal')->group(function () {
        // Loan Application Paths
        Route::get('/loans/apply', [DashboardController::class, 'showLoanApplicationForm'])->name('portal.loans.apply');
        Route::post('/loans/apply', [DashboardController::class, 'submitLoanApplication'])->name('portal.loans.store');

        // Welfare Claim Paths
        Route::get('/welfare/request', [DashboardController::class, 'showWelfareRequestForm'])->name('portal.welfare.apply');
        Route::post('/welfare/request', [DashboardController::class, 'submitWelfareRequest'])->name('portal.welfare.store');

        // Passbook Download Path
        Route::get('/passbook/download', [DashboardController::class, 'downloadPersonalPassbook'])->name('portal.passbook.download');
    });


});

require __DIR__.'/auth.php';

