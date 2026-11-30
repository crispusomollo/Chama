<?php

namespace App\Http\Controllers;

use App\Models\ShareLedger;
use Illuminate\Http\Request;

class ShareLedgerController extends Controller
{
    /*public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | FETCH ALL ENTRIES TO COMPUTE ACCURATE RUNNING BALANCES (OLDEST FIRST)
        |--------------------------------------------------------------------------
        *
        $allEntries = ShareLedger::with(['borrower', 'contribution'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $runningTotal = 0;
        foreach ($allEntries as $entry) {
            // Credit increases the pool, debit decreases it
            $runningTotal += (($entry->credit ?? 0) - ($entry->debit ?? 0));
            $entry->computed_running_balance = $runningTotal;
        }

        // 🔥 FLIP THE COLLECTION: So the most recent entries display at the top
        $reversedEntries = $allEntries->reverse();
        // Manually slices the collection using LengthAwarePaginator

        /*
        |--------------------------------------------------------------------------
        | MANUALLY PAGINATE THE SORTED COLLECTION TO EXACTLY 20 ITEMS
        |--------------------------------------------------------------------------
        *
        $page = $request->input('page', 1);
        $perPage = 20;
        $entries = new \Illuminate\Pagination\LengthAwarePaginator(
            $reversedEntries->forPage($page, $perPage),
            $reversedEntries->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        /*
        |--------------------------------------------------------------------------
        | KPI CARDS (PRESERVED ACCURATE DATA COUNTS)
        |--------------------------------------------------------------------------
        *
        $totalShares = ShareLedger::sum('credit');

        $totalMembers = ShareLedger::distinct('borrower_id')
            ->count('borrower_id');

        $totalTransactions = ShareLedger::count();

        return view(
            'financials.shares_ledger',
            compact(
                'entries',
                'totalShares',
                'totalMembers',
                'totalTransactions'
            )
        );
    }*/


    /*public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | FIXED: HIGH-PERFORMANCE DATABASE PAGINATION
        |--------------------------------------------------------------------------
        | We let the database engine handle the sorting and slicing on disk.
        | This only loads 20 rows into RAM at any given time, saving your server!
        |--------------------------------------------------------------------------
        *
        $entries = ShareLedger::with(['borrower', 'contribution'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc') // Direct secondary fallback sort order
            ->paginate(20);*/

        /*
        |--------------------------------------------------------------------------
        | FIXED SORTING: ABSOLUTE RECENT ENTRIES AT THE TOP
        |--------------------------------------------------------------------------
        | By sorting strictly by 'id' desc first, the very last rows written to 
        | the database disk disk will always pin right to the top of the UI page.
        |--------------------------------------------------------------------------
        *
        $entries = ShareLedger::with(['borrower', 'contribution'])
            ->orderBy('id', 'desc') // 🚀 FORCE THE NEWEST DISK SAVES TO THE TOP
            ->paginate(20);

        /*
        |--------------------------------------------------------------------------
        | RECALCULATE KPI SUMMARY METRICS
        |--------------------------------------------------------------------------
        *
        $totalShares = ShareLedger::sum('credit'); 
        $totalTransactions = ShareLedger::count();
        
        // Count unique members who have shared holdings cleanly
        $totalMembers = ShareLedger::distinct('borrower_id')->count('borrower_id');

        return view('financials.shares_ledger', compact(
            'entries',
            'totalShares',
            'totalMembers',
            'totalTransactions'
        ));
    }*/

    /**
     * Display the Shares Ledger with historical chronological running balances.
     * REFACTORED: Computes precise running totals dynamically to clear dividend gaps.
     */
    public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | 1. FETCH ALL ENTRIES CHRONOLOGICALLY (Oldest First) TO BUILD BALANCES
        |--------------------------------------------------------------------------
        */
        $allEntries = ShareLedger::with(['borrower', 'contribution'])
            ->orderBy('id', 'asc') // Read sequentially from oldest to newest
            ->get();

        // THE MATHEMATICAL RECONCILIATION LOOP
        $runningTotal = 0;
        foreach ($allEntries as $entry) {
            // Credits add capital, debits deduct capital volume
            $runningTotal += (($entry->credit ?? 0) - ($entry->debit ?? 0));
            
            // Assign the dynamically calculated total to a new object property
            $entry->computed_running_balance = $runningTotal; 
        }

        /*
        |--------------------------------------------------------------------------
        | 2. FLIP THE MATRIX: Pin the most recent transaction entries to the top
        |--------------------------------------------------------------------------
        */
        $reversedEntries = $allEntries->reverse()->values();

        /*
        |--------------------------------------------------------------------------
        | 3. MULTI-COLUMN INTERFACE PAGINATION SPLICING
        |--------------------------------------------------------------------------
        */
        $page = $request->input('page', 1);
        $perPage = 20;
        
        $entries = new \Illuminate\Pagination\LengthAwarePaginator(
            $reversedEntries->forPage($page, $perPage),
            $reversedEntries->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        /*
        |--------------------------------------------------------------------------
        | 4. RECALCULATE OVERVIEW METRICS
        |--------------------------------------------------------------------------
        */
        $totalShares = ShareLedger::sum('credit') - ShareLedger::sum('debit'); 
        $totalTransactions = ShareLedger::count();
        $totalMembers = ShareLedger::distinct('borrower_id')->count('borrower_id');

        return view('financials.shares_ledger', compact(
            'entries',
            'totalShares',
            'totalMembers',
            'totalTransactions'
        ));
    }

}

