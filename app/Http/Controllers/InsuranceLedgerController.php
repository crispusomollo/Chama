<?php

namespace App\Http\Controllers;

use App\Models\InsuranceLedger;
use Illuminate\Http\Request;

class InsuranceLedgerController extends Controller
{
    public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | FETCH ALL ENTRIES TO COMPUTE ACCURATE RUNNING BALANCES (OLDEST FIRST)
        |--------------------------------------------------------------------------
        */
        $allLedger = InsuranceLedger::with(['borrower', 'contribution'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $runningTotal = 0;
        foreach ($allLedger as $entry) {
            $runningTotal += (($entry->credit ?? 0) - ($entry->debit ?? 0));
            $entry->computed_running_balance = $runningTotal;
        }

        // 🔥 FLIP THE COLLECTION: Put the newest transactions at the top
        $reversedLedger = $allLedger->reverse();

        /*
        |--------------------------------------------------------------------------
        | MANUALLY PAGINATE THE SORTED COLLECTION TO EXACTLY 20 ITEMS
        |--------------------------------------------------------------------------
        */
        $page = $request->input('page', 1);
        $perPage = 20;
        $ledger = new \Illuminate\Pagination\LengthAwarePaginator(
            $reversedLedger->forPage($page, $perPage),
            $reversedLedger->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        /*
        |--------------------------------------------------------------------------
        | KPI CARDS
        |--------------------------------------------------------------------------
        */

        //$totalInsurance = InsuranceLedger::sum('credit');
        $totalInsurance = InsuranceLedger::sum('credit') - InsuranceLedger::sum('debit');

        $totalTransactions = InsuranceLedger::count();

        $totalMembers = InsuranceLedger::distinct('borrower_id')->count();

        return view(
            'financials.insurance_ledger',
            compact(
                'ledger',
                'totalInsurance',
                'totalTransactions',
                'totalMembers'
            )
        );
    }
}

