<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DividendAllocationService;
use App\Models\DividendPayoutsLog;
use Illuminate\Support\Facades\Auth;

class DividendController extends Controller
{
    protected $dividendService;

    /**
     * Dependency injection initialization mapping.
     */
    public function __construct(DividendAllocationService $dividendService)
    {
        $this->dividendService = $dividendService;
    }

    /**
     * 📊 Method A: Display the master dashboard form list register.
     */
    public function index(Request $request)
    {
        // Restrict access to administrators and treasurers
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized registry access.'); }

        // Fetch historical dividend distribution event logs from the database
        $historyLogs = DividendPayoutsLog::with(['authorizer', 'allocations.member'])
            ->orderBy('financial_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Check if an inline real-time preview simulation request was initiated
        $previewData = null;
        $requestedPool = (float) $request->input('total_profit_pool', 0);
        
        if ($requestedPool > 0) {
            $previewData = $this->dividendService->previewAllocations($requestedPool);
        }

        return view('financials.dividends', compact('historyLogs', 'previewData', 'requestedPool'));
    }

    /**
     * 🚀 Method B: Authorize and execute the final dividend distribution event.
     */
    public function store(Request $request)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized.'); }

        $request->validate([
            'financial_year'           => 'required|integer|min:2000|max:' . (date('Y') + 1),
            'total_profit_pool'        => 'required|numeric|min:1',
            'board_resolution_minutes' => 'required|string|min:10|max:2000',
        ]);

        try {
            $this->dividendService->executePayout(
                $request->input('financial_year'),
                $request->input('total_profit_pool'),
                $request->input('board_resolution_minutes')
            );

            return redirect()->route('dividends.index')
                ->with('success', '🎉 Success: Profit pool split allocation successfully disbursed and logged into member account rows.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', '🛑 Core Processing Failure: ' . $e->getMessage());
        }
    }

    /**
     * 🖨️ Method C: Show explicit breakdown allocations list for a past log event.
     */
    public function show($id)
    {
        $log = DividendPayoutsLog::with(['authorizer', 'allocations.member'])->findOrFail($id);
        return view('financials.dividends_ledger', compact('log'));
    }

    /**
     * Compile and stream a clean, institutional-grade Microsoft Excel spreadsheet tracking a past payout.
     */
    public function exportExcel($id)
    {
        $log = DividendPayoutsLog::with(['authorizer', 'allocations.member'])->findOrFail($id);

        return response()->streamDownload(function () use ($log) {
            echo view('financials.exports.dividends_excel', compact('log'))->render();
        }, 'Chama_Dividends_Allocation_Report_FY' . $log->financial_year . '_' . date('Ymd') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    /**
     * Compile and stream a print-ready, audited A4 Portrait PDF file capturing all member allocation payouts.
     */
    public function exportPdf($id)
    {
        $log = DividendPayoutsLog::with(['authorizer', 'allocations.member'])->findOrFail($id);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.dividends_pdf', compact('log'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Chama_Dividends_Audit_Statement_FY{$log->financial_year}.pdf");
    }

}

