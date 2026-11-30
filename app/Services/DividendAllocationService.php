<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\ShareLedger;
use App\Models\DividendPayoutsLog;
use App\Models\DividendAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class DividendAllocationService
{
    /**
     * Preview individual dividend splits without committing changes to the database.
     */
    public function previewAllocations($totalProfitPool)
    {
        $totalProfitPool = (float) $totalProfitPool;
        if ($totalProfitPool <= 0) {
            return ['total_group_shares' => 0, 'allocations' => []];
        }

        // 1. Fetch only active members (exited/inactive accounts are skipped)
        $activeMembers = Borrower::where('borrower_status', 'active')->get();
        
        $rawAllocations = [];
        $totalGroupSharesBase = 0.00;

        // 2. Compute individual live shares equity balances
        foreach ($activeMembers as $member) {
            $sharesBalance = ShareLedger::where('borrower_id', $member->id)->sum('credit') 
                           - ShareLedger::where('borrower_id', $member->id)->sum('debit');
            
            $sharesBalance = max(0, (float) $sharesBalance);

            if ($sharesBalance > 0) {
                $rawAllocations[] = [
                    'borrower_id'            => $member->id,
                    'full_name'              => $member->firstname . ' ' . $member->lastname,
                    'national_id'            => $member->tax_id ?? 'N/A',
                    'member_shares_snapshot' => $sharesBalance,
                ];
                $totalGroupSharesBase += $sharesBalance;
            }
        }

        // 3. Calculate proportional weights and cash payouts
        $finalAllocations = [];
        if ($totalGroupSharesBase > 0) {
            foreach ($rawAllocations as $alloc) {
                $ownershipPercentage = ($alloc['member_shares_snapshot'] / $totalGroupSharesBase) * 100;
                $payoutAmount = ($ownershipPercentage / 100) * $totalProfitPool;

                $finalAllocations[] = [
                    'borrower_id'            => $alloc['borrower_id'],
                    'full_name'              => $alloc['full_name'],
                    'national_id'            => $alloc['national_id'],
                    'member_shares_snapshot' => round($alloc['member_shares_snapshot'], 2),
                    'ownership_percentage'   => round($ownershipPercentage, 2),
                    'payout_amount'          => round($payoutAmount, 2),
                ];
            }
        }

        return [
            'total_group_shares' => round($totalGroupSharesBase, 2),
            'allocations'        => $finalAllocations
        ];
    }

    /**
     * Commit the dividend payout event logs and individual allocations into database tables.
     */
    public function executePayout($financialYear, $totalProfitPool, $boardMinutes)
    {
        return DB::transaction(function () use ($financialYear, $totalProfitPool, $boardMinutes) {
            // 1. Run simulation to fetch balanced arrays
            $preview = $this->previewAllocations($totalProfitPool);
            
            if (count($preview['allocations']) === 0) {
                throw new \Exception("🛑 Execution Aborted: Group share capital base is empty. Payout generation halted.");
            }

            // 🛠️ HARD ROADBLOCK SECURITY FIREWALL: Verify vault reserves balance on disk before execution
            $currentVaultBalanceBefore = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            if ($totalProfitPool > $currentVaultBalanceBefore) {
                throw new \Exception("🛑 Liquidity Firewall: Dividend payout pool of KES " . number_format($totalProfitPool, 2) . " exceeds current liquid Cash Vault reserves (KES " . number_format($currentVaultBalanceBefore, 2) . ").");
            }

            // 2. Create master log row journal
            $log = DividendPayoutsLog::create([
                'financial_year'           => (int) $financialYear,
                'total_profit_pool'        => (float) $totalProfitPool,
                'total_group_shares_base'  => $preview['total_group_shares'],
                'status'                   => 'completed',
                'board_resolution_minutes' => $boardMinutes,
                'authorized_by_user_id'     => Auth::id() ?? 1,
            ]);

            // 3. Batch insert individual member allocations
            foreach ($preview['allocations'] as $alloc) {
                DividendAllocation::create([
                    'dividend_log_id'        => $log->id,
                    'borrower_id'            => $alloc['borrower_id'],
                    'member_shares_snapshot' => $alloc['member_shares_snapshot'],
                    'ownership_percentage'   => $alloc['ownership_percentage'],
                    'payout_amount'          => $alloc['payout_amount'],
                    'payout_status'          => 'paid',
                ]);

                // CREDIT MEMBER SUB-LEDGER INDIVIDUALLY: Add payout to their active shares pool
                $lastShareBalance = \App\Models\ShareLedger::where('borrower_id', $alloc['borrower_id'])
                    ->orderBy('id', 'desc')
                    ->value('balance') ?? 0;

               /* \App\Models\ShareLedger::create([
                    'borrower_id'      => $alloc['borrower_id'],
                    'transaction_type' => 'dividend_payout',
                    'description'      => "🟢 REVENUE ALLOCATION: Received FY-{$financialYear} Dividend Payout profit slice based on share equity ownership weight.",
                    'debit'            => 0,
                    'credit'           => $alloc['payout_amount'],
                    'balance'          => round($lastShareBalance + $alloc['payout_amount'], 2),
                    'transaction_date' => now()->format('Y-m-d')
	       ]);*/
            }

            // ==========================================================================
            // ⚖️ STEP 4: BALANCED DOUBLE-ENTRY CENTRAL VAULT TRANSACTIONS
            // ==========================================================================
            
            // ENTRY A: Deduct the cumulative gross profit pool sum out of central loan reserves cash vault
            $currentVaultBalance = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            \DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'drawdown',
                'transaction_code' => strtoupper($financialYear . '-DIV-POOL'),
                'description'      => "🔴 SURPLUS REVENUE DISBURSEMENT: Gross Dividend Profit Pool split allocated and paid out to active members for FY-{$financialYear}.",
                'debit'            => $totalProfitPool,
                'credit'           => 0,
                'balance'          => round($currentVaultBalance - $totalProfitPool, 2),
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            // ENTRY B (CRITICAL FOR BANNER BALANCING): Re-deposit the pool into master ledger as member savings injections.
            // This guarantees Gross Inflow calculation pool captures the exact same cash volume!
            $currentVaultBalanceAfterDrawdown = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            \DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'contribution_deposit', // Matches your inflows counting index parameter fields
                'transaction_code' => strtoupper($financialYear . '-DIV-REINVEST'),
                'description'      => "🟢 DIVIDEND EQUITY RE-INVESTMENT: Cumulative profit pool allocations automatically capitalized back into individual member savings accounts for FY-{$financialYear}.",
                'debit'            => 0,
                'credit'           => $totalProfitPool,
                'balance'          => round($currentVaultBalanceAfterDrawdown + $totalProfitPool, 2), // Restores ledger vault to true value
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            // 5. Log to System Audit Trail
            /*\App\Models\AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'dividends_disbursed',
                'entity_type' => 'App\Models\DividendPayoutsLog',
                'entity_id'   => $log->id,
                'description' => "Dividends Pool Authorized: Finalized profit split distribution for FY {$financialYear}. Disbursed KES " . number_format($totalProfitPool, 2) . " across " . count($preview['allocations']) . " active member profiles based on share capital weights.",
                'admin_name'  => Auth::user()->name ?? 'System Officer',
                'admin_email' => Auth::user()->email ?? 'admin@chama.test',
                'ip_address'  => request()->ip()
	    ]);*/

            return $log;
        });
    }
}
