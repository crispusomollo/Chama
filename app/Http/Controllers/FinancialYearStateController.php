<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\FinancialYearState;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FinancialYearStateController extends Controller
{
    /**
     * 📊 Method A: Display the Year-End Close Control Desk layout view.
     */
    public function index()
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized.'); }

        // Fetch past year state logs from the database
        $yearsStates = FinancialYearState::orderBy('calendar_year', 'desc')->get();

        // Dynamically pre-calculate live metrics for the current active calendar year rollover preview
        $currentYear = date('Y');
        $liveSharesAggregate = DB::table('share_ledgers')->sum('credit') - DB::table('share_ledgers')->sum('debit');
        $liveReservesAggregate = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;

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

        // Check if the year is already locked closed on database rows
        $existsLocked = FinancialYearState::where('calendar_year', $year)
            ->where('status', 'locked_closed')
            ->exists();

        if ($existsLocked) {
            return redirect()->back()->with('error', "🛑 Period Lockout: Financial Year {$year} is already closed and audit-locked.");
        }

        return DB::transaction(function () use ($year, $request) {
            // Compile dynamic snapshot parameters totals matching this calendar moment roll
            $sharesSnapshot = DB::table('share_ledgers')->sum('credit') - DB::table('share_ledgers')->sum('debit');
            $reservesSnapshot = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;

            // Commit the immutable locking gate flag inside database configurations
            $state = FinancialYearState::updateOrCreate(
                ['calendar_year' => $year],
                [
                    'status'                    => 'locked_closed',
                    'closed_at_date'            => now()->format('Y-m-d'),
                    'closed_shares_aggregate'   => round($sharesSnapshot, 2),
                    'closed_reserves_aggregate' => round($reservesSnapshot, 2),
                    'audit_closure_notes'       => $request->audit_closure_notes,
                    'closed_by_user_id'         => Auth::id() ?? 1,
                ]
            );

            // Log event straight to System Audit Trails
            AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'financial_year_closed',
                'entity_type' => 'App\Models\FinancialYearState',
                'entity_id'   => $state->id,
                'description' => "FISCAL CLOSURE SECURED: Financial Calendar Year {$year} has been permanently audit-locked. Frozen Shares Base: KES " . number_format($sharesSnapshot, 2) . " | Frozen Vault Reserve Till: KES " . number_format($reservesSnapshot, 2) . ". Back-dated accounting adjustments for this calendar block are now completely disabled.",
                'admin_name'  => Auth::user()->name ?? 'System Officer',
                'admin_email' => Auth::user()->email ?? 'admin@chama.test',
                'ip_address'  => $request->ip()
            ]);

            return redirect()->route('financials.year_close.index')
                ->with('success', "🎉 Success: Fiscal Calendar Period [FY-{$year}] successfully closed and permanently locked against back-dated mutations.");
        });
    }
}

