<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\FinancialYearState;
use App\Services\AuditTrailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FinancialYearStateController extends Controller
{
    private function getTotalVaultCash(): float
    {
        $central  = DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit');
        $loans    = DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit');
        $expenses = DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit');

        return round($central + $loans + $expenses, 2);
    }

    /**
     * 📊 Method A: Display the Year-End Close Control Desk layout view.
     */
    public function index()
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized.'); }

        $yearsStates = FinancialYearState::orderBy('calendar_year', 'desc')->get();
        $currentYear = date('Y');
        $liveSharesAggregate = round(DB::table('share_ledgers')->sum('credit') - DB::table('share_ledgers')->sum('debit'), 2);
        $liveReservesAggregate = $this->getTotalVaultCash();

        return view('financials.year_close_desk', compact('yearsStates', 'currentYear', 'liveSharesAggregate', 'liveReservesAggregate'));
    }

    /**
     * 🔒 Method B: Lock and close a financial calendar year permanently.
     */
    public function store(Request $request)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized.'); }

        $request->validate([
            'calendar_year'       => 'required|integer|min:2000|max:' . date('Y'),
            'audit_closure_notes' => 'required|string|min:10|max:1000',
        ]);

        $year = $request->calendar_year;

        $existsLocked = FinancialYearState::where('calendar_year', $year)
            ->where('status', 'locked_closed')
            ->exists();

        if ($existsLocked) {
            return redirect()->back()->with('error', "🛑 Period Lockout: Financial Year {$year} is already closed and audit-locked.");
        }

        return DB::transaction(function () use ($year, $request) {
            $sharesSnapshot = round(DB::table('share_ledgers')->sum('credit') - DB::table('share_ledgers')->sum('debit'), 2);
            $reservesSnapshot = $this->getTotalVaultCash();

            $state = FinancialYearState::updateOrCreate(
                ['calendar_year' => $year],
                [
                    'status'                    => 'locked_closed',
                    'closed_at_date'            => now()->format('Y-m-d'),
                    'closed_shares_aggregate'   => $sharesSnapshot,
                    'closed_reserves_aggregate' => $reservesSnapshot,
                    'audit_closure_notes'       => $request->audit_closure_notes,
                    'closed_by_user_id'         => Auth::id() ?? 1,
                ]
            );

            AuditTrailService::log(
                'system',
                'financial_year_closed',
                "FISCAL CLOSURE SECURED: Financial Calendar Year {$year} has been permanently audit-locked. Frozen Shares Base: KES " . number_format($sharesSnapshot, 2) . " | Frozen Total Vault Cash: KES " . number_format($reservesSnapshot, 2) . ". Back-dated accounting adjustments for this calendar block are now completely disabled.",
                $state,
                null,
                $state->toArray()
            );

            return redirect()->route('financials.year_close.index')
                ->with('success', "🎉 Success: Fiscal Calendar Period [FY-{$year}] successfully closed and permanently locked against back-dated mutations.");
        });
    }
}
