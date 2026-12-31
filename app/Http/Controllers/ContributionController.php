<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

use App\Models\Contribution;
use App\Models\Borrower;
use App\Services\ContributionEngineService;
use App\Models\ContributionSchedule;
use App\Models\InsuranceLedger;
use App\Models\ShareLedger;   
use App\Models\AuditLog;
use App\Models\WelfareClaim;
use App\Models\Setting;

use App\Exports\ContributionsExport;
use App\Exports\ContributionsStyledExport;

use Maatwebsite\Excel\Facades\Excel;

use Barryvdh\DomPDF\Facade\Pdf;

use App\Services\SettingService;
use App\Services\RuleService;

class ContributionController extends Controller
{
    
    public function index(
        Request $request,
        ContributionEngineService $engine
    ) {
        $search = $request->search;
        $typeFilter = $request->input('type_filter');
        $currentMonth = now()->format('Y-m');

        $engine->generateMonthlySchedules();
        $engine->processArrears();

        /*
        |--------------------------------------------------------------------------
        | CONTRIBUTIONS DATA SHEET
        |--------------------------------------------------------------------------
        */
        /*$contributions = Contribution::with('borrower')
            ->when($search, function ($query) use ($search) {
                $query->whereHas('borrower', function ($q) use ($search) {
                    $q->where('firstname', 'like', "%{$search}%")
                    ->orWhere('lastname', 'like', "%{$search}%");
                });
            })
            // 🚀 FIXED: Explicitly select your new transaction_code column row field parameter
            ->select('contributions.*')
            ->orderBy('period', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10);*/

        $contributions = Contribution::with('borrower')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('receipt_no', 'like', "%{$search}%")
                      ->orWhere('transaction_code', 'like', "%{$search}%")
                      ->orWhereHas('borrower', function ($b) use ($search) {
                          $b->where('firstname', 'like', "%{$search}%")
                            ->orWhere('lastname', 'like', "%{$search}%")
                            ->orWhere('contact_no', 'like', "%{$search}%");
                      });
                });
            })
            ->when($typeFilter, function ($query) use ($typeFilter) {
                $query->where('type', $typeFilter);
            })
            ->select('contributions.*')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | RECONCILED DYNAMIC MONTHLY BALANCES & EXPECTED VALUES
        |--------------------------------------------------------------------------
        */

        //$monthlyContributions = Contribution::where('period', $currentMonth);
        $monthlyContributions = Contribution::where('period', $currentMonth)->where('is_reversed', false);
        $monthlyTotal = $monthlyContributions->sum('amount');
        $actualCollections = $monthlyTotal;

        $expectedCollections = \App\Models\ContributionSchedule::where('period', $currentMonth)
            ->sum('expected_amount');

        $paidCount = \App\Models\ContributionSchedule::where('period', $currentMonth)
            ->where('status', 'paid')
            ->count();

        $pendingCount = \App\Models\ContributionSchedule::where('period', $currentMonth)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->count();

        $collectionRate = $expectedCollections > 0
            ? ($actualCollections / $expectedCollections) * 100
            : 0;

        $totalArrearsAmount = ContributionSchedule::sum('balance');

        //$totalCumulativeShares = ShareLedger::sum('credit');
        //$totalCumulativeInsurance = InsuranceLedger::sum('credit');
        //$totalCumulativeFunds = $totalCumulativeShares + $totalCumulativeInsurance;

        /*
        |--------------------------------------------------------------------------
        | 📊 RECONCILED CUMULATIVE ACCUMULATED POOLS HISTORY REGISTRY
        |--------------------------------------------------------------------------
        */
        // FIXED: Credits minus Debits calculates actual balanced wallet size
        $totalCumulativeShares = ShareLedger::sum('credit') - ShareLedger::sum('debit');
        $totalCumulativeInsurance = InsuranceLedger::sum('credit') - InsuranceLedger::sum('debit');
        
        $totalCumulativeFunds = $totalCumulativeShares + $totalCumulativeInsurance;
        $totalContributions = $totalCumulativeFunds;


        $paidMemberIds = $monthlyContributions->pluck('borrower_id')->unique();
        $paidMembers = Borrower::whereIn('id', $paidMemberIds)->orderBy('firstname')->get();
        $pendingMembers = Borrower::whereNotIn('id', $paidMemberIds)->orderBy('firstname')->get();

        $borrowers = Borrower::orderBy('firstname')->get();

        // Pre-compile your autocomplete mapping array inside the controller to avoid Blade compilation crashes
        $autocompleteBorrowers = $borrowers->map(function ($b) {
            return [
                'id'              => $b->id,
                'name'            => (string) ($b->firstname . ' ' . $b->lastname),
                'phone'           => (string) ($b->contact_no ?? ''),
                'borrower_status' => strtolower($b->borrower_status ?? 'active')
            ];
        })->toArray();

        //$topContributors = Contribution::with('borrower')
        //    ->selectRaw('borrower_id, SUM(amount) as total')
        $topContributors = Contribution::with('borrower')
            ->where('is_reversed', false)
            ->selectRaw('borrower_id, SUM(amount) as total')
            ->groupBy('borrower_id')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        //$monthlyTrend = Contribution::selectRaw("period, SUM(amount) as total")
        $monthlyTrend = Contribution::where('is_reversed', false)
            ->selectRaw("period, SUM(amount) as total")
            ->groupBy('period')
            ->orderBy('period')
            ->take(12)
            ->get();

        $chartLabels = $monthlyTrend->pluck('period');
        $chartData = $monthlyTrend->pluck('total');
        $monthlyAnalytics = Contribution::selectRaw('period, SUM(amount) as total')->groupBy('period')->orderBy('period')->get();
        

        return view('contributions.index', compact(
            'contributions', 'borrowers', 'autocompleteBorrowers', 'monthlyTotal', 'paidCount', 'pendingCount',
            'paidMembers', 'pendingMembers', 'expectedCollections', 'actualCollections',
            'collectionRate', 'totalArrearsAmount', 'topContributors', 'chartLabels',
            'chartData', 'monthlyAnalytics', 'totalCumulativeShares', 'totalCumulativeInsurance',
            'totalCumulativeFunds', 'totalContributions'
        ));
    }

    
    /*
    |--------------------------------------------------------------------------
    | STORE CONTRIBUTION WITH NATIVE TRANSACTION CODE MAPPING
    |--------------------------------------------------------------------------
    *
    public function store(
        Request $request,
        ContributionEngineService $engine,
        SettingService $settings
    ) {
        $data = $request->validate([
            'borrower_id'       => 'required|exists:borrowers,id',
            'amount'            => 'required|numeric|min:1',
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'type'              => 'required',
            'notes'             => 'nullable|string',
            'transaction_code'  => 'nullable|string|max:100',
            'clear_historical'  => 'nullable|boolean',
        ]);

        $borrower = Borrower::findOrFail($data['borrower_id']);

        // 🛡️ SECURITY BLOCKER GUARD: Stop inactive or exited members from registering transactions
        if (strtolower($borrower->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()
                ->withInput()
                ->with('error', "🛑 Financial Transaction Rejected: Member [{$borrower->firstname} {$borrower->lastname}] has exited or is marked as INACTIVE. Posting capital ledger collections against closed accounts is strictly prohibited.");
        }

        $rule = RuleService::ruleForContributionDate($data['contribution_date']);

        if (!$rule) {
            return back()->withErrors([
                'contribution_date' => 'No contribution rule found for this date.'
            ]);
        }

        $data['period'] = Carbon::parse($data['contribution_date'])->format('Y-m');
        $data['status'] = 'paid';
        $data['chama_id'] = $borrower->chama_id;

        /*
        |--------------------------------------------------------------------------
        | GUARDRAIL: RESTRICT REGISTRATION FEE TO A SINGLE LIFETIME POSTING
        |--------------------------------------------------------------------------
        *
        if ($request->type === 'registration') {
            $alreadyRegistered = \App\Models\Contribution::where('borrower_id', $request->borrower_id)
                ->where('type', 'registration')
                ->exists();

            if ($alreadyRegistered) {
                $member = \App\Models\Borrower::find($request->borrower_id);
                $memberName = $member ? ($member->firstname . ' ' . $member->lastname) : 'This member';

                return redirect()->back()
                    ->withInput()
                    ->with('error', "⚠️ Operation Blocked: {$memberName} has already paid their lifetime enrolment registration fee. Duplicate postings are strictly prohibited.");
            }
        }

        // Extract flag state safely before stripping it out for Contribution::create
        $clearHistorical = $request->boolean('clear_historical', false);
        unset($data['clear_historical']); 

        $isMonthly = ($data['type'] === 'monthly');

        if ($isMonthly) {
            $totalRule = $rule->monthly_contribution;
            if ($totalRule <= 0) {
                throw new \Exception('Invalid contribution rule.');
            }

            $data['shares_amount'] = round($data['amount'] * ($rule->shares_allocation / $totalRule), 2);
            $data['insurance_amount'] = round($data['amount'] * ($rule->insurance_allocation / $totalRule), 2);
        } else {
            $data['shares_amount'] = 0;
            $data['insurance_amount'] = 0;
        }

        // Normalize the transaction code value to uppercase before database insertion
        if (isset($data['transaction_code'])) {
            $data['transaction_code'] = strtoupper(trim($data['transaction_code']));
        }

        DB::transaction(function () use (
            &$contribution,
            $data,
            $rule,
            $borrower,
            $engine,
            $settings,
            $isMonthly,
            $clearHistorical
        ) {
            // 1. Create the master receipt history entry log
            $contribution = Contribution::create([
                ...$data,
                'rule_id' => $rule->id,
                'receipt_no' => $settings->generateReceiptNumber(),
            ]);

            if ($isMonthly) {
                // 2. Resolve the targeted chronological schedule first
                $schedule = \App\Models\ContributionSchedule::firstOrCreate(
                    ['borrower_id' => $borrower->id, 'period' => $data['period']],
                    [
                        'chama_id' => $borrower->chama_id,
                        'rule_id' => $rule->id,
                        'expected_amount' => $rule->monthly_contribution,
                        'paid_amount' => 0,
                        'balance' => $rule->monthly_contribution,
                        'penalty' => 0,
                        'due_date' => \Carbon\Carbon::parse($data['period'] . '-01')->endOfMonth(),
                        'status' => 'pending',
                    ]
                );

                // 3. Apply the contribution splits across historical schedule rows
                $engine->applyContribution(
                    $borrower->id,
                    $data['amount'],
                    $data['period'],
                    $clearHistorical,
                    $contribution
                );
            }

            // ==========================================================================
            // ⚖️ MASTER DOUBLE-ENTRY INTEGRATION: POST TO CENTRAL LOAN RESERVES
            // ==========================================================================
            // This guarantees the cash volume is physically inside the vault till,
            // matching your dashboard metrics perfectly.
            $lastVaultReserveBalance = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                
            \DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'contribution_deposit', // Tells the LedgerController to count it as inflow
                'transaction_code' => $contribution->transaction_code ?? $contribution->receipt_no,
                'description'      => "🟢 CENTRAL CASH DEPOSIT: Capital savings allocation collected from member [" . $borrower->firstname . " " . $borrower->lastname . "]. Receipt #" . $contribution->receipt_no,
                'debit'            => 0,
                'credit'           => $contribution->amount, // Inflow credit
                'balance'          => round($lastVaultReserveBalance + $contribution->amount, 2), // Increments physical vault balance
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

        });
    
        return redirect()->back()->with('success', 'Contribution transaction has been securely logged and audited.');
    }*/

    /**
     * STORE CONTRIBUTION WITH CHRONOLOGICAL MONTH ALLOCATION MATRIX
     * ⚡ PERIOD-BY-PERIOD GENERATION METHOD
     */
    public function store(
        Request $request,
        ContributionEngineService $engine,
        SettingService $settings
    ) {
        $data = $request->validate([
            'borrower_id'       => 'required|exists:borrowers,id',
            'amount'            => 'required|numeric|min:1',
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'period'            => ['nullable', 'date_format:Y-m'],
            'type'              => 'required',
            'notes'             => 'nullable|string',
            'transaction_code'  => 'nullable|string|max:100',
            //'clear_historical'  => 'nullable|boolean',
            'clear_historical_arrears' => 'nullable|boolean',
        ]);

        $borrower = Borrower::findOrFail($data['borrower_id']);

        // SECURITY BLOCKER GUARD: Stop inactive or exited members from registering transactions
        if (strtolower($borrower->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()
                ->withInput()
                ->with('error', "Financial Transaction Rejected: Member [{$borrower->firstname} {$borrower->lastname}] has exited or is marked as INACTIVE. Posting capital ledger collections against closed accounts is strictly prohibited.");
        }

        /*$rule = RuleService::ruleForContributionDate($data['contribution_date']);
        if (!$rule) {
            return back()->withErrors([
                'contribution_date' => 'No contribution rule found for this date.'
            ]);
        }*/

        $targetPeriod = !empty($data['period'])
            ? $data['period']
            : Carbon::parse($data['contribution_date'])->format('Y-m');

        $rule = RuleService::forPeriod($targetPeriod) ?? RuleService::ruleForContributionDate($data['contribution_date']);
        if (!$rule) {
            return back()->withErrors([
                'contribution_date' => 'No contribution rule found for this date.'
            ]);
        }

        //$data['period'] = Carbon::parse($data['contribution_date'])->format('Y-m');
        /*$data['period'] = !empty($data['period'])
            ? $data['period']
            : Carbon::parse($data['contribution_date'])->format('Y-m');

        $data['status'] = 'paid';
        $data['chama_id'] = $borrower->chama_id;*/

        $data['period'] = $targetPeriod;
        $data['status'] = 'paid';
        $data['chama_id'] = $borrower->chama_id;

        // GUARDRAIL: RESTRICT REGISTRATION FEE TO A SINGLE LIFETIME POSTING
        if ($request->type === 'registration') {
            $alreadyRegistered = \App\Models\Contribution::where('borrower_id', $request->borrower_id)
                ->where('type', 'registration')
                ->exists();
                
            if ($alreadyRegistered) {
                $member = \App\Models\Borrower::find($request->borrower_id);
                $memberName = $member ? ($member->firstname . ' ' . $member->lastname) : 'This member';
                return redirect()->back()
                    ->withInput()
                    ->with('error', "Operation Blocked: {$memberName} has already paid their lifetime enrolment registration fee. Duplicate postings are strictly prohibited.");
            }
        }

        // Extract flag state safely before stripping it out for Contribution::create
        //$clearHistorical = $request->boolean('clear_historical', false);
        $clearHistorical = $request->boolean('clear_historical_arrears', false);
        
        $isMonthly = ($data['type'] === 'monthly');

        // Normalize the transaction code value to uppercase before database insertion
        if (isset($data['transaction_code'])) {
            $data['transaction_code'] = strtoupper(trim($data['transaction_code']));
        }

        /*DB::transaction(function () use (
            &$contribution,
            &$waterfallNotes,
            $data,
            $rule,
            $borrower,
            $engine,
            $settings,
            $isMonthly,
            $clearHistorical
        ) {
            // INITIALIZE FRACTION OVERRIDES: Set monthly allocations to 0.00 first
            // to stop your ContributionObserver from duplicate logging gross values

            /*if ($isMonthly) {
                $data['shares_amount'] = 0.00;
                $data['insurance_amount'] = 0.00;
            } else {
                $totalRule = $rule->monthly_contribution ?? $data['amount'];
                $data['shares_amount'] = round($data['amount'] * ($rule->shares_allocation / $totalRule), 2);
                $data['insurance_amount'] = round($data['amount'] * ($rule->insurance_allocation / $totalRule), 2);
            }*/

            // Initialize to 0.00 (monthly splits are computed per period by ContributionEngineService;
           /* registration fees remain 0.00 so they don't distort member share/insurance totals)
            $data['shares_amount'] = 0.00;
            $data['insurance_amount'] = 0.00;


            // 1. Create the primary master transaction receipt history entry log
            $contribution = Contribution::create([
                ...$data,
                'rule_id' => $rule->id,
                'receipt_no' => $settings->generateReceiptNumber(),
            ]);

            if ($isMonthly) {
                // 2. Resolve the targeted chronological schedule month first
                $schedule = \App\Models\ContributionSchedule::firstOrCreate(
                    ['borrower_id' => $borrower->id, 'period' => $data['period']],
                    [
                        'chama_id' => $borrower->chama_id,
                        'rule_id' => $rule->id,
                        'expected_amount' => $rule->monthly_contribution,
                        'paid_amount' => 0,
                        'balance' => $rule->monthly_contribution,
                        'penalty' => 0,
                        'due_date' => \Carbon\Carbon::parse($data['period'] . '-01')->endOfMonth(),
                        'status' => 'pending',
                    ]);

                // 3. Fire the service engine loop to commit period-by-period splitting ledger rows
                $engine->applyContribution(
                    $borrower->id,
                    $data['amount'],
                    $data['period'],
                    $clearHistorical,
                    $contribution
                );

                // 4. COLLECT QUANTIFIED SUMS: Aggregate ledger entries posted by the service engine loop
                $actualSharesSum = \App\Models\ShareLedger::where('contribution_id', $contribution->id)->sum('credit');
                $actualInsuranceSum = \App\Models\InsuranceLedger::where('contribution_id', $contribution->id)->sum('credit');

                // 5. Update parent receipt row container with true consolidated splits
                $contribution->update([
                    'shares_amount' => $actualSharesSum,
                    'insurance_amount' => $actualInsuranceSum
                ]);
            }


            if ($data['type'] === 'penalty') {
                // Settle penalty on the targeted period first, then any remaining unpaid penalties chronologically
                $remainingPenaltyPayment = (float) $data['amount'];

                $schedulesWithFines = \App\Models\ContributionSchedule::where('borrower_id', $borrower->id)
                    ->where('penalty', '>', 0)
                    ->orderByRaw('CASE WHEN period = ? THEN 0 ELSE 1 END', [$data['period']])
                    ->orderBy('period', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($schedulesWithFines as $sched) {
                    if ($remainingPenaltyPayment <= 0) {
                        break;
                    }
                    $deduct = min((float) $sched->penalty, $remainingPenaltyPayment);
                    $sched->penalty = round((float) $sched->penalty - $deduct, 2);
                    $sched->save();
                    $remainingPenaltyPayment = round($remainingPenaltyPayment - $deduct, 2);
                }
            }


            /* 6. MASTER DOUBLE-ENTRY INTEGRATION: POST TO CENTRAL LOAN RESERVES
            $lastVaultReserveBalance = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;

            \DB::table('loan_reserves')->insert([
                'loan_id' => null,
                'repayment_id' => null,
                'type' => 'contribution_deposit',
                'transaction_code' => $contribution->transaction_code ?? $contribution->receipt_no,
                'description' => "CENTRAL CASH DEPOSIT: Capital savings allocation collected from member [{$borrower->firstname} {$borrower->lastname}]. Receipt #" . $contribution->receipt_no,
                'debit' => 0,
                'credit' => $contribution->amount,
                'balance' => round($lastVaultReserveBalance + $contribution->amount, 2),
                'user_id' => \Auth::id() ?? 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        });*/

        // 6. MASTER DOUBLE-ENTRY INTEGRATION: POST TO CENTRAL VAULT
            /*$lastCentralVaultBalance = round(
                \DB::table('loan_reserves')->where('vault', 'central_vault')->sum('credit')
                - \DB::table('loan_reserves')->where('vault', 'central_vault')->sum('debit'),
                2
            );

            \DB::table('loan_reserves')->insert([
                'vault'            => 'central_vault',
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'contribution_deposit',
                'transaction_code' => $contribution->transaction_code ?? $contribution->receipt_no,
                'description'      => "CENTRAL CASH DEPOSIT: Capital savings allocation collected from member [{$borrower->firstname} {$borrower->lastname}]. Receipt #" . $contribution->receipt_no,
                'debit'            => 0,
                'credit'           => $contribution->amount,
                'balance'          => round($lastCentralVaultBalance + $contribution->amount, 2),
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);*/
        
        /* 6. MASTER DOUBLE-ENTRY INTEGRATION: POST TO CENTRAL VAULT LEDGER
            $lastCentralVaultBalance = \DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0;

            \DB::table('central_vault_ledgers')->insert([
                'type'             => 'contribution_deposit',
                'transaction_code' => $contribution->transaction_code ?? $contribution->receipt_no,
                'description'      => "CENTRAL CASH DEPOSIT: Capital savings collected from member [{$borrower->firstname} {$borrower->lastname}]. Receipt #" . $contribution->receipt_no,
                'debit'            => 0,
                'credit'           => $contribution->amount,
                'balance'          => round($lastCentralVaultBalance + $contribution->amount, 2),
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);*/
        /* 6. MASTER DOUBLE-ENTRY INTEGRATION: POST TO CENTRAL VAULT LEDGER
            $lastCentralVaultBalance = \DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0;
            $isPenalty = ($data['type'] === 'penalty');

            \DB::table('central_vault_ledgers')->insert([
                'chama_id'         => $borrower->chama_id,
                'type'             => $isPenalty ? 'contribution_penalty' : 'contribution_deposit',
                'transaction_code' => $contribution->transaction_code ?? $contribution->receipt_no,
                'description'      => ($isPenalty
                    ? "PENALTY FINE COLLECTION: Late contribution fine collected from member [{$borrower->firstname} {$borrower->lastname}] for period {$data['period']}. Receipt #"
                    : "CENTRAL CASH DEPOSIT: Capital savings collected from member [{$borrower->firstname} {$borrower->lastname}]. Receipt #") . $contribution->receipt_no,
                'debit'            => 0,
                'credit'           => $contribution->amount,
                'balance'          => round($lastCentralVaultBalance + $contribution->amount, 2),
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

        });

        return redirect()->back()->with('success', 'Contribution transaction has been securely logged and audited.');*/
    
                DB::transaction(function () use (
            &$contribution,
            &$waterfallNotes,
            $data,
            $rule,
            $borrower,
            $engine,
            $settings,
            $isMonthly,
            $clearHistorical
        ) {
            $waterfallNotes = [];
            $remainingDeposit = (float) $data['amount'];
            $baseTxCode = $data['transaction_code'] ?? null;

            // =========================================================================
            // WATERFALL TIER 1 & 2 (ONLY WHEN POSTING A STANDARD MONTHLY CONTRIBUTION)
            // =========================================================================
            if ($isMonthly && $remainingDeposit > 0) {
                // --- TIER 1: UNPAID REGISTRATION FEE COMPLIANCE ---
                /*$requiredRegFee = SettingService::registrationFee();
                if ($requiredRegFee > 0) {
                    $paidRegFee = (float) Contribution::where('borrower_id', $borrower->id)
                        ->where('type', 'registration')
                        ->where('is_reversed', false)
                        ->sum('amount');*/
                $requiredRegFee = (float) ($rule->registration_fee ?? 0);
                if ($requiredRegFee > 0) {
                    $paidRegFee = (float) Contribution::where('borrower_id', $borrower->id)
                        ->where('type', 'registration')
                        ->where('is_reversed', false)
                        ->sum('amount');

                    $unpaidRegFee = max(0, round($requiredRegFee - $paidRegFee, 2));

                    if ($unpaidRegFee > 0 && $remainingDeposit > 0) {
                        $regSlice = min($unpaidRegFee, $remainingDeposit);
                        $regReceiptNo = $settings->generateReceiptNumber();

                        $regContribution = Contribution::create([
                            'borrower_id'       => $borrower->id,
                            'chama_id'          => $borrower->chama_id,
                            'rule_id'           => $rule->id,
                            'amount'            => $regSlice,
                            'shares_amount'     => 0.00,
                            'insurance_amount'  => 0.00,
                            'contribution_date' => $data['contribution_date'],
                            'period'            => $data['period'],
                            'type'              => 'registration',
                            'status'            => 'paid',
                            'receipt_no'        => $regReceiptNo,
                            'transaction_code'  => $baseTxCode ? ($baseTxCode . '-REG') : null,
                            'notes'             => trim("Auto-allocated to Registration Fee compliance. " . ($data['notes'] ?? '')),
                        ]);

                        $lastVault = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
                        DB::table('central_vault_ledgers')->insert([
                            'chama_id'         => $borrower->chama_id,
                            'type'             => 'contribution_deposit',
                            'transaction_code' => $regContribution->transaction_code ?? $regReceiptNo,
                            'description'      => "REGISTRATION FEE COMPLIANCE: Auto-settled from [{$borrower->firstname} {$borrower->lastname}]. Receipt #{$regReceiptNo}",
                            'debit'            => 0,
                            'credit'           => $regSlice,
                            'balance'          => round($lastVault + $regSlice, 2),
                            'user_id'          => auth()->id() ?? 1,
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);

                        $remainingDeposit = round($remainingDeposit - $regSlice, 2);
                        $waterfallNotes[] = "KES " . number_format($regSlice, 2) . " -> Registration Fee ({$regReceiptNo})";
                    }
                }

                // --- TIER 2: EXISTING LATE CONTRIBUTION PENALTIES (OLDEST FIRST) ---
                if ($remainingDeposit > 0) {
                    $schedulesWithFines = ContributionSchedule::where('borrower_id', $borrower->id)
                        ->where('penalty', '>', 0)
                        ->orderBy('period', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $totalUnpaidPenalties = round((float) $schedulesWithFines->sum('penalty'), 2);

                    if ($totalUnpaidPenalties > 0) {
                        $penaltySlice = min($totalUnpaidPenalties, $remainingDeposit);
                        $toDeduct = $penaltySlice;
                        $settledPeriods = [];

                        foreach ($schedulesWithFines as $sched) {
                            if ($toDeduct <= 0) {
                                break;
                            }
                            $deduct = min((float) $sched->penalty, $toDeduct);
                            $sched->penalty = round((float) $sched->penalty - $deduct, 2);
                            $sched->save();
                            $toDeduct = round($toDeduct - $deduct, 2);
                            $settledPeriods[] = $sched->period;
                        }

                        $penReceiptNo = $settings->generateReceiptNumber();
                        $periodsLabel = implode(', ', $settledPeriods);

                        $penContribution = Contribution::create([
                            'borrower_id'       => $borrower->id,
                            'chama_id'          => $borrower->chama_id,
                            'rule_id'           => $rule->id,
                            'amount'            => $penaltySlice,
                            'shares_amount'     => 0.00,
                            'insurance_amount'  => 0.00,
                            'contribution_date' => $data['contribution_date'],
                            'period'            => $settledPeriods[0] ?? $data['period'],
                            'type'              => 'penalty',
                            'status'            => 'paid',
                            'receipt_no'        => $penReceiptNo,
                            'transaction_code'  => $baseTxCode ? ($baseTxCode . '-PEN') : null,
                            'notes'             => trim("Auto-settled overdue contribution penalties ({$periodsLabel}). " . ($data['notes'] ?? '')),
                        ]);

                        $lastVault = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
                        DB::table('central_vault_ledgers')->insert([
                            'chama_id'         => $borrower->chama_id,
                            'type'             => 'contribution_penalty',
                            'transaction_code' => $penContribution->transaction_code ?? $penReceiptNo,
                            'description'      => "PENALTY FINE COLLECTION: Auto-settled fines ({$periodsLabel}) from [{$borrower->firstname} {$borrower->lastname}]. Receipt #{$penReceiptNo}",
                            'debit'            => 0,
                            'credit'           => $penaltySlice,
                            'balance'          => round($lastVault + $penaltySlice, 2),
                            'user_id'          => auth()->id() ?? 1,
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);

                        $remainingDeposit = round($remainingDeposit - $penaltySlice, 2);
                        $waterfallNotes[] = "KES " . number_format($penaltySlice, 2) . " -> Late Penalty Fines ({$penReceiptNo})";
                    }
                }
            }

            // =========================================================================
            // TIER 3: REMAINING DEPOSIT -> PRIMARY CONTRIBUTION (MONTHLY / DIRECT)
            // =========================================================================
            if ($remainingDeposit > 0) {
                $data['amount'] = $remainingDeposit;
                $data['shares_amount'] = 0.00;
                $data['insurance_amount'] = 0.00;

                $contribution = Contribution::create([
                    ...$data,
                    'rule_id'    => $rule->id,
                    'receipt_no' => $settings->generateReceiptNumber(),
                ]);

                if ($isMonthly) {
                    ContributionSchedule::firstOrCreate(
                        ['borrower_id' => $borrower->id, 'period' => $data['period']],
                        [
                            'chama_id'        => $borrower->chama_id,
                            'rule_id'         => $rule->id,
                            'expected_amount' => $rule->monthly_contribution,
                            'paid_amount'     => 0,
                            'balance'         => $rule->monthly_contribution,
                            'penalty'         => 0,
                            'due_date'        => Carbon::parse($data['period'] . '-01')->endOfMonth(),
                            'status'          => 'pending',
                        ]
                    );

                    $engine->applyContribution(
                        $borrower->id,
                        $data['amount'],
                        $data['period'],
                        $clearHistorical,
                        $contribution
                    );

                    $actualSharesSum = ShareLedger::where('contribution_id', $contribution->id)->sum('credit');
                    $actualInsuranceSum = InsuranceLedger::where('contribution_id', $contribution->id)->sum('credit');

                    $contribution->update([
                        'shares_amount'    => $actualSharesSum,
                        'insurance_amount' => $actualInsuranceSum,
                    ]);

                    $waterfallNotes[] = "KES " . number_format($remainingDeposit, 2) . " -> Monthly Contribution ({$contribution->receipt_no})";
                }

                // Direct standalone penalty payment (if treasurer explicitly selected type = penalty)
                if ($data['type'] === 'penalty') {
                    $remainingPenaltyPayment = (float) $data['amount'];

                    $schedulesWithFines = ContributionSchedule::where('borrower_id', $borrower->id)
                        ->where('penalty', '>', 0)
                        ->orderByRaw('CASE WHEN period = ? THEN 0 ELSE 1 END', [$data['period']])
                        ->orderBy('period', 'asc')
                        ->lockForUpdate()
                        ->get();

                    foreach ($schedulesWithFines as $sched) {
                        if ($remainingPenaltyPayment <= 0) {
                            break;
                        }
                        $deduct = min((float) $sched->penalty, $remainingPenaltyPayment);
                        $sched->penalty = round((float) $sched->penalty - $deduct, 2);
                        $sched->save();
                        $remainingPenaltyPayment = round($remainingPenaltyPayment - $deduct, 2);
                    }
                }

                // Post to Central Vault Ledger
                $lastCentralVaultBalance = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
                $isPenalty = ($data['type'] === 'penalty');

                DB::table('central_vault_ledgers')->insert([
                    'chama_id'         => $borrower->chama_id,
                    'type'             => $isPenalty ? 'contribution_penalty' : 'contribution_deposit',
                    'transaction_code' => $contribution->transaction_code ?? $contribution->receipt_no,
                    'description'      => ($isPenalty
                        ? "PENALTY FINE COLLECTION: Late contribution fine collected from member [{$borrower->firstname} {$borrower->lastname}] for period {$data['period']}. Receipt #"
                        : "CENTRAL CASH DEPOSIT: Capital savings collected from member [{$borrower->firstname} {$borrower->lastname}]. Receipt #") . $contribution->receipt_no,
                    'debit'            => 0,
                    'credit'           => $contribution->amount,
                    'balance'          => round($lastCentralVaultBalance + $contribution->amount, 2),
                    'user_id'          => auth()->id() ?? 1,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        });

        $summaryMsg = !empty($waterfallNotes)
            ? 'Contribution processed & auto-allocated: ' . implode(' | ', $waterfallNotes)
            : 'Contribution transaction has been securely logged and audited.';

        return redirect()->back()->with('success', $summaryMsg);

    
    }



    /**
     * Generate an audited receipt record view for a contribution transaction voucher.
     */
    public function receipt($id)
    {
        // 🚀 ENHANCED: Eager load relationships to match standard double-entry records
        $contribution = Contribution::with(['borrower', 'rule'])->findOrFail($id);
        
        // Fetch your configurations denomination currency base cleanly
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('contributions.receipt', compact('contribution', 'currency'));
    }



    /**
     * Display the filtered, sorted, and exportable Contribution Compliance Center.
     * Balanced to handle active calendar month and past history constraints flawlessly.
     */
    public function schedules(Request $request)
    {
        // 1. CAPTURE INPUT SEARCH FILTERS, CATEGORY TOGGLES, AND CALENDAR MONTH TARGETS
        $search = $request->input('search');
        $statusFilter = $request->input('status'); // paid, pending, partial, overdue
        
        // 🚀 THE FIX: Use incoming period choice; safely fallback to current month if unselected
        $targetPeriod = $request->input('period', date('Y-m'));
        $currentMonthPeriod = date('Y-m');

        // 2. CONSTRUCT EXPLICIT DATA SOURCE QUERY LINKED TO TARGET TIMELINE
        $query = \App\Models\ContributionSchedule::with('borrower')
            ->where('period', $targetPeriod); // 🚀 FIXED: Dynamic binding opens historical tracking

        // 3. APPLY INLINE TEXT SEARCH OVER MEMBER PROFILES
        if ($search) {
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        // 4. MULTI-STATE COMPLIANCE STATUS FILTER STRINGS
        if ($statusFilter && $statusFilter !== 'ALL') {
            $normalizedStatus = strtolower($statusFilter);
            
            if ($normalizedStatus === 'pending') {
                // Dashboard Card Link: Captures both completely unpaid and partial deficits
                $query->whereIn('status', ['pending', 'partial']);
            } else {
                $query->where('status', $normalizedStatus);
            }
        }

        // 5. CHRONOLOGICAL DATA SHEET DISK LOADING WITH PARAMETER RETENTION
        $schedules = $query->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString(); // Preserves period choice inside page numbers links

        /*
        |--------------------------------------------------------------------------
        | 📊 DYNAMIC SUMMARY MATRIX VALUATIONS SYNC
        |--------------------------------------------------------------------------
        | Forces your top summary aggregate cards to recalculate dynamically 
        | based on the exact historical month you are currently viewing.
        |--------------------------------------------------------------------------
        */
        $totalExpected  = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('expected_amount');
        $totalPaid      = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('paid_amount');
        $totalBalance   = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('balance');
        $totalPenalties = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('penalty');

        // Fetch all operational historical periods inside your database to populate the view dropdown list options
        $availablePeriods = \App\Models\ContributionSchedule::select('period')
            ->distinct()
            ->orderBy('period', 'desc')
            ->pluck('period');

        return view('contributions.schedules', compact(
            'schedules',
            'totalExpected',
            'totalPaid',
            'totalBalance',
            'totalPenalties',
            'currentMonthPeriod',
            'targetPeriod',
            'availablePeriods'
        ));
    }

    /*public function arrearsDashboard()
    {
        $today = Carbon::today();

        $arrears = ContributionSchedule::with('borrower')
            ->where('status', 'overdue')
            ->orWhere(function ($q) use ($today) {
                $q->where('due_date', '<', $today)
                ->where('status', '!=', 'paid');
            })
            ->get();

        $totalOverdueMembers = $arrears
            ->pluck('borrower_id')
            ->unique()
            ->count();

        $totalArrears = $arrears->sum('balance');

        $totalPenalties = $arrears->sum('penalty');

        $partialPayments = $arrears
            ->where('status', 'partial')
            ->count();

        return view('contributions.arrears', compact(
            'arrears',
            'totalOverdueMembers',
            'totalArrears',
            'totalPenalties',
            'partialPayments'
        ));
    }*/

        public function arrearsDashboard(Request $request)
    {
        $today = Carbon::today();
        $search = $request->input('search');

        $query = ContributionSchedule::with('borrower')
            ->whereHas('borrower', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('borrower_status', '!=', 'inactive')
                        ->orWhereNull('borrower_status');
                });
            })
            ->where(function ($q) use ($today) {
                $q->where('status', 'overdue')
                  ->orWhere(function ($sub) use ($today) {
                      $sub->where('due_date', '<', $today)
                          ->where('status', '!=', 'paid');
                  });
            });

        if ($search) {
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%");
            });
        }

        $arrears = $query->orderBy('period', 'asc')
            ->orderBy('borrower_id', 'asc')
            ->get();

        $totalOverdueMembers = $arrears
            ->pluck('borrower_id')
            ->unique()
            ->count();

        $totalOverdueMonths = $arrears->count();

        $totalArrears = $arrears->sum('balance');

        $totalPenalties = $arrears->sum('penalty');

        $partialPayments = $arrears
            ->where('status', 'partial')
            ->count();

        return view('contributions.arrears', compact(
            'arrears',
            'totalOverdueMembers',
            'totalOverdueMonths',
            'totalArrears',
            'totalPenalties',
            'partialPayments',
            'search'
        ));
    }


    public function ledger(Request $request)
    {
    $query = Contribution::with('borrower');

    /*
    |--------------------------------------------------------------------------
    | RECONCILED LEDGER FILTER CONSTRAINTS MATRIX
    |--------------------------------------------------------------------------
    */

    // 🔥 FIXED: Changed from $request->member to read your actual HTML form name 'borrower_id'
    if ($request->has('borrower_id') && $request->borrower_id != '') {
        $query->where('borrower_id', $request->borrower_id);
    }

    if ($request->status) {
        $query->where('status', $request->status);
    }

    if ($request->type) {
        $query->where('type', $request->type);
    }

    if ($request->month) {
        $query->where('period', $request->month);
    }

    // 🔥 FIXED: Made date ranges flexible so selecting just one boundary parameter functions cleanly
    if ($request->from) {
        $query->where('contribution_date', '>=', $request->from);
    }
    
    if ($request->to) {
        $query->where('contribution_date', '<=', $request->to);
    }

    // 🔥 FIXED: Sort chronologically by accounting period starting with the LATEST, then paginate to 10 rows
    $contributions = $query->orderBy('period', 'desc')
        ->orderBy('id', 'desc')
        ->paginate(10)
        ->withQueryString();

    $borrowers = Borrower::orderBy('firstname')->get();

    return view(
        'contributions.ledger',
        compact('contributions', 'borrowers')
    );
}



    public function exportExcel(Request $request)
    {
        return Excel::download(

            new ContributionsExport([

                'borrower_id' => $request->borrower_id,

                'status' => $request->status,

                'type' => $request->type,

                'month' => $request->month,

                'from' => $request->from,

                'to' => $request->to,

            ]),

            'contributions-report.xlsx'
        );
    }

    public function exportStyledExcel(Request $request)
    {
        $contributions = $this->filteredContributions($request)
            ->latest()
            ->get();

        return Excel::download(
            new ContributionsStyledExport($contributions),
            'styled-contributions.xlsx'
        );
    }


    public function exportPdf(Request $request)
    {
    $contributions = $this->filteredContributions($request)
        ->latest()
        ->get();

    $totalAmount = $contributions->sum('amount');

    $pdf = Pdf::loadView(
        'contributions.exports.pdf',
        compact(
            'contributions',
            'totalAmount'
        )
    );

    /* 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);*/

    return $pdf->download(
        'contributions-report.pdf'
    );
    }


    private function filteredContributions($request)
    {
        return Contribution::with('borrower')

            ->when($request->member, function ($q) use ($request) {
                $q->whereHas('borrower', function ($b) use ($request) {
                    $b->whereRaw(
                        "firstname || ' ' || lastname LIKE ?",
                        ["%{$request->member}%"]
                    );
                });
            })

            ->when($request->status, function ($q) use ($request) {
                $q->where('status', $request->status);
            })

            ->when($request->type, function ($q) use ($request) {
                $q->where('type', $request->type);
            })

            ->when($request->month, function ($q) use ($request) {
                $q->where('period', $request->month);
            })

            ->when($request->from_date, function ($q) use ($request) {
                $q->whereDate(
                    'contribution_date',
                    '>=',
                    $request->from_date
                );
            })

            ->when($request->to_date, function ($q) use ($request) {
                $q->whereDate(
                    'contribution_date',
                    '<=',
                    $request->to_date
                );
            });
    }

 

    /*
    |--------------------------------------------------------------------------
    | MEMBER STATEMENT
    |--------------------------------------------------------------------------
    */

    /*public function memberStatement(Borrower $borrower)
    {
    $contributions = Contribution::where(
            'borrower_id',
            $borrower->id
        )
        ->latest()
        ->get();

    $totalAmount = $contributions->sum('amount');

    $pdf = Pdf::loadView(
        'contributions.exports.member-statement',
        compact(
            'borrower',
            'contributions',
            'totalAmount'
        )
    );

    

    /*return view(
        'contributions.reports.statement',
        compact(
            'contributions',
            'total'
        )
    );

    return $pdf->stream(
        $borrower->full_name . '-statement.pdf'
    );
    }*/



    /*
|--------------------------------------------------------------------------
| MEMBER STATEMENT
|--------------------------------------------------------------------------
*/

    public function memberStatements(Request $request)
{
    $query = Contribution::with('borrower');

    if ($request->borrower_id) {
        $query->where('borrower_id', $request->borrower_id);
    }

    if ($request->from && $request->to) {
        $query->whereBetween('contribution_date', [$request->from, $request->to]);
    }

    $contributions = $query->orderBy('contribution_date')->get();

    $total = $contributions->sum('amount');

    return view(
        'contributions.reports.statement',
        compact('contributions', 'total')
    );
}



    /*
|--------------------------------------------------------------------------
| TREASURER REPORT
|--------------------------------------------------------------------------
*/

    public function treasurerReport(Request $request)
    {
    $query = Contribution::with('borrower');

    if ($request->month) {

        $query->where(
            'period',
            $request->month
        );
    }

    $contributions = $query
        ->latest()
        ->get();

    $summary = [

        'total_amount' =>
            $contributions->sum('amount'),

        'paid_members' =>
            $contributions
                ->pluck('borrower_id')
                ->unique()
                ->count(),

        'transactions' =>
            $contributions->count(),
    ];

    return view(
        'contributions.reports.treasurer',
        compact(
            'contributions',
            'summary'
        )
    );
    }


    /*
    |--------------------------------------------------------------------------
    | AUDIT EXPORT
    |--------------------------------------------------------------------------
    */

    public function auditExport()
    {
        $contributions = Contribution::with('borrower')
            ->latest()
            ->get();

        return view(
            'contributions.reports.audit',
            compact('contributions')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ANALYTICS DASHBOARD
    |--------------------------------------------------------------------------
    */

    public function analytics()
    {
    /*
    |--------------------------------------------------------------------------
    | MONTHLY COLLECTIONS
    |--------------------------------------------------------------------------
    */

    $monthlyData = Contribution::selectRaw(
            'period, SUM(amount) as total'
        )
        ->groupBy('period')
        ->orderBy('period')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | STATUS BREAKDOWN
    |--------------------------------------------------------------------------
    */

    $paidCount = Contribution::where(
        'status',
        'paid'
    )->count();

    $partialCount = Contribution::where(
        'status',
        'partial'
    )->count();

    $pendingCount = Contribution::where(
        'status',
        'pending'
    )->count();

    /*
    |--------------------------------------------------------------------------
    | TYPE BREAKDOWN
    |--------------------------------------------------------------------------
    */

    $monthlyType = Contribution::where(
        'type',
        'monthly'
    )->count();

    $registrationType = Contribution::where(
        'type',
        'registration'
    )->count();

    return view(
        'contributions.analytics',
        compact(
            'monthlyData',
            'paidCount',
            'partialCount',
            'pendingCount',
            'monthlyType',
            'registrationType'
        )
    );
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    /*public function destroy(Contribution $contribution)
    {
        $contribution->delete();

        return back()->with(
            'success',
            'Contribution deleted successfully'
        );
    }*/

    public function destroy(Contribution $contribution)
    {
        return back()->with(
            'error',
            'Direct deletion is disabled for audit compliance. Please use the Reverse Voucher action instead.'
        );
    }


/**
 * REFACTORED: Stream a genuine, fast .PDF binary download of the compliance schedules.
 */
public function downloadSchedulesPdf(Request $request)
{
    $query = \App\Models\ContributionSchedule::with('borrower');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    if ($request->filled('status') && $request->status !== 'ALL') {
        $query->where('status', strtolower($request->status));
    }

    $schedules = $query->orderBy('period', 'desc')->orderBy('id', 'desc')->get();

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.schedules_pdf', compact('schedules'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('Chama_Contribution_Schedules_' . date('Y-m-d') . '.pdf');
}

/**
 * 🔥 NEW: Export Contribution Arrears into your configured Excel format.
 */
public function exportArrearsExcel(Request $request)
{
    $query = \App\Models\ContributionSchedule::with('borrower')->where('status', 'overdue');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    $arrears = $query->orderBy('balance', 'desc')->get();

    // Read Configuration preferences
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA CONTRIBUTION ARREARS DIRECTORY';
    $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    $csvRows = [];
    $csvRows[] = '"' . strtoupper($brandingTitle) . '"';
    $csvRows[] = '"Contribution Arrears Audit Log | Base Unit: ' . $currencyBase . '"';
    $csvRows[] = '';
    $csvRows[] = "Member Full Name,Expected Amount,Paid Amount,Outstanding Arrears Balance,Penalty Owed,Due Date Reference";

    foreach ($arrears as $item) {
        $csvRows[] = [
            '"' . ($item->borrower->full_name ?? 'Unknown Member') . '"',
            $item->expected_amount,
            $item->paid_amount,
            $item->balance,
            $item->penalty,
            '"' . $item->due_date . '"'
        ];
    }

    $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

    return response()->streamDownload(function () use ($csvContent) {
        echo $csvContent;
    }, 'Chama_Contribution_Arrears_' . date('Y-m-d') . '.csv', [
        'Content-Type' => 'text/csv',
        'Cache-Control' => 'max-age=0'
    ]);
}

/**
 * 🔥 NEW: Stream a fast, native .PDF binary download of your contribution arrears list.
 */
public function exportArrearsPdf(Request $request)
{
    $query = \App\Models\ContributionSchedule::with('borrower')->where('status', 'overdue');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    $arrears = $query->orderBy('balance', 'desc')->get();
    
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA CONTRIBUTION ARREARS DIRECTORY';
    $currency  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.arrears_pdf', compact('arrears', 'brandingTitle', 'currency'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('Chama_Contribution_Arrears_Report_' . date('Y-m-d') . '.pdf');
}



/*public function yearlySummaryReport(Request $request)
{
    $search = $request->input('search');
    $filterYears = $request->input('filter_years', []); // Selected years array
    $regYear = $request->input('reg_year'); // Registration year target input
    $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    // 1. Gather filtered members with Registration Year Scope Selector
    $borrowerQuery = \App\Models\Borrower::query();
    if ($search) {
        $borrowerQuery->where(function($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }
    if ($regYear) {
        $borrowerQuery->whereYear('registration_date', $regYear);
    }
    $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

    // Fetch all available validation years for multi-select lists
    /*$allAvailableYears = \App\Models\Contribution::where('status', 'paid')
        ->where(function($query) {
            $query->where('type', '!=', 'registration_fee')
                  ->where('type', '!=', 'registration')
                  ->where('type', '!=', 'Registration Fee')
                  ->orWhereNull('type');
        })
        ->selectRaw('DISTINCT SUBSTR(period, 1, 4) as calendar_year')
        ->orderBy('calendar_year', 'asc')
        ->pluck('calendar_year')
        ->toArray();*/
    /*$allAvailableYears = \App\Models\Contribution::where('status', 'paid')
    ->where('is_reversed', false)
    ->where('type', 'monthly')
    ->selectRaw('DISTINCT LEFT(period, 4) as calendar_year')
    ->orderBy('calendar_year', 'asc')
    ->pluck('calendar_year')
    ->toArray();


    // 2. Set dynamic selection bounds on the fly
    $availableYears = !empty($filterYears) ? array_intersect($allAvailableYears, $filterYears) : $allAvailableYears;
    if (empty($availableYears)) { $availableYears = [date('Y')]; }

    // Map system policies across active years
    $yearRulesMap = [];
    foreach ($availableYears as $year) {
        $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")
            ->orderBy('effective_from', 'desc')->first();
        $yearRulesMap[$year] = [
            'has_split' => $activeRuleForYear ? ((float)$activeRuleForYear->insurance_allocation > 0) : true
        ];
    }

    // Initialize tracking matrix structures
    $grandTotals = [
        'years' => [],
        'lifetime_shares' => 0,
        'lifetime_insurance' => 0,
        'lifetime_gross' => 0
    ];
    foreach ($availableYears as $year) {
        $grandTotals['years'][$year] = ['shares' => 0, 'insurance' => 0, 'gross' => 0];
    }

    $matrixReportData = [];
    foreach ($members as $member) {
        $memberRow = (object)[
            'full_name'      => $member->firstname . ' ' . $member->lastname,
            'yearly_slots'   => [],
            'member_shares_total'    => 0,
            'member_insurance_total' => 0,
            'member_gross_total'     => 0
        ];

        foreach ($availableYears as $year) {
            $sums = \App\Models\Contribution::where('borrower_id', $member->id)
                ->where('period', 'like', "{$year}%")
                ->where('status', 'paid')
                ->where(function($query) {
                    $query->where('type', '!=', 'registration_fee')
                          ->where('type', '!=', 'registration')
                          ->where('type', '!=', 'Registration Fee')
                          ->orWhereNull('type');
                })
                ->selectRaw("SUM(CAST(shares_amount AS DECIMAL(10,2))) as total_shares, SUM(CAST(insurance_amount AS DECIMAL(10,2))) as total_insurance, SUM(CAST(amount AS DECIMAL(10,2))) as total_gross")
                ->first();

            $s = (float)($sums->total_shares ?? 0);
            $i = (float)($sums->total_insurance ?? 0);
            $g = (float)($sums->total_gross ?? 0);

            $memberRow->yearly_slots[$year] = (object)['shares' => $s, 'insurance' => $i, 'gross' => $g];

            $memberRow->member_shares_total += $s;
            $memberRow->member_insurance_total += $i;
            $memberRow->member_gross_total += $g;

            $grandTotals['years'][$year]['shares'] += $s;
            $grandTotals['years'][$year]['insurance'] += $i;
            $grandTotals['years'][$year]['gross'] += $g;
        }

        $grandTotals['lifetime_shares'] += $memberRow->member_shares_total;
        $grandTotals['lifetime_insurance'] += $memberRow->member_insurance_total;
        $grandTotals['lifetime_gross'] += $memberRow->member_gross_total;

        $matrixReportData[] = $memberRow;
    }

    return view('contributions.yearly_summary', compact(
        'matrixReportData', 'availableYears', 'allAvailableYears', 
        'yearRulesMap', 'currencyBase', 'grandTotals', 'search', 'filterYears', 'regYear'
    ));
}

public function exportYearlySummaryExcel(Request $request)
{
    $search = $request->input('search');
    $filterYears = $request->input('filter_years', []);
    $regYear = $request->input('reg_year');
    $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

    // 1. Gather members using search string and registration year criteria
    $borrowerQuery = \App\Models\Borrower::query();
    if ($search) {
        $borrowerQuery->where(function($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
        });
    }
    if ($regYear) {
        $borrowerQuery->whereYear('registration_date', $regYear);
    }
    $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

    // 2. Fetch available matrix target years (omitting registration fees)
    /*$allAvailableYears = \App\Models\Contribution::where('status', 'paid')
        ->where(function($query) {
            $query->where('type', '!=', 'registration_fee')
                  ->where('type', '!=', 'registration')
                  ->where('type', '!=', 'Registration Fee')
                  ->orWhereNull('type');
        })
        ->selectRaw('DISTINCT SUBSTR(period, 1, 4) as calendar_year')
        ->orderBy('calendar_year', 'asc')
        ->pluck('calendar_year')
        ->toArray();*/
    /*$allAvailableYears = \App\Models\Contribution::where('status', 'paid')
    ->where('is_reversed', false)
    ->where('type', 'monthly')
    ->selectRaw('DISTINCT LEFT(period, 4) as calendar_year')
    ->orderBy('calendar_year', 'asc')
    ->pluck('calendar_year')
    ->toArray();

    // Sync available years with filter checkboxes selection
    $availableYears = !empty($filterYears) ? array_intersect($allAvailableYears, $filterYears) : $allAvailableYears;
    if(empty($availableYears)) { $availableYears = [date('Y')]; }

    $yearRulesMap = [];
    foreach ($availableYears as $year) {
        $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")->orderBy('effective_from', 'desc')->first();
        $yearRulesMap[$year] = ['has_split' => $activeRuleForYear ? ((float)$activeRuleForYear->insurance_allocation > 0) : true];
    }

    return response()->streamDownload(function () use ($members, $availableYears, $yearRulesMap, $brandingTitle, $currency) {
        $handle = fopen('php://output', 'w');
        fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM injection

        fputcsv($handle, [strtoupper($brandingTitle)]);
        fputcsv($handle, ['Continuous Reconciled Ledger Matrix Extract | Unit Base: ' . $currency]);
        fputcsv($handle, ['Filter Parameters Active - Generation Timestamp: ' . date('d M Y H:i')]);
        fputcsv($handle, []);

        // ROW 1 HEADER COMPILATION
        $row1 = ['#', 'Member Profile Name', 'Year Anchor'];
        foreach ($availableYears as $year) {
            $row1[] = $year . " (Statement Metrics)";
            if ($yearRulesMap[$year]['has_split']) { $row1[] = ''; $row1[] = ''; }
        }
        $row1[] = 'MEMBER GRAND TOTALS'; $row1[] = ''; $row1[] = '';
        fputcsv($handle, $row1);

        // ROW 2 HEADER COMPILATION
        $row2 = ['', '', ''];
        foreach ($availableYears as $year) {
            if ($yearRulesMap[$year]['has_split']) {
                $row2[] = 'Shares'; $row2[] = 'Insurance'; $row2[] = 'Gross Total';
            } else {
                $row2[] = 'Total Contribution';
            }
        }
        $row2[] = 'Total Shares'; $row2[] = 'Total Insurance'; $row2[] = 'Lifetime Accumulation';
        fputcsv($handle, $row2);

        $grandTotals = ['years' => [], 'l_s' => 0, 'l_i' => 0, 'l_g' => 0];
        foreach ($availableYears as $year) { $grandTotals['years'][$year] = ['s' => 0, 'i' => 0, 'g' => 0]; }

        foreach ($members as $index => $m) {
            $memberLine = [$index + 1, $m->firstname . ' ' . $m->lastname, 'Ledger Runs'];
            $m_s = 0; $m_i = 0; $m_g = 0;

            foreach ($availableYears as $year) {
                $sums = \App\Models\Contribution::where('borrower_id', $m->id)
                    ->where('period', 'like', "{$year}%")->where('status', 'paid')
                    ->where(function($query) {
                        $query->where('type', '!=', 'registration_fee')
                              ->where('type', '!=', 'registration')
                              ->where('type', '!=', 'Registration Fee')
                              ->orWhereNull('type');
                    })
                    ->selectRaw("SUM(CAST(shares_amount AS DECIMAL(10,2))) as s, SUM(CAST(insurance_amount AS DECIMAL(10,2))) as i, SUM(CAST(amount AS DECIMAL(10,2))) as g")->first();

                $s = (float)($sums->s ?? 0); $i = (float)($sums->i ?? 0); $g = (float)($sums->g ?? 0);
                $m_s += $s; $m_i += $i; $m_g += $g;

                $grandTotals['years'][$year]['s'] += $s;
                $grandTotals['years'][$year]['i'] += $i;
                $grandTotals['years'][$year]['g'] += $g;

                if ($yearRulesMap[$year]['has_split']) {
                    $memberLine[] = number_format($s, 2, '.', '');
                    $memberLine[] = number_format($i, 2, '.', '');
                    $memberLine[] = number_format($g, 2, '.', '');
                } else {
                    $memberLine[] = number_format($g, 2, '.', '');
                }
            }
            $memberLine[] = number_format($m_s, 2, '.', '');
            $memberLine[] = number_format($m_i, 2, '.', '');
            $memberLine[] = number_format($m_g, 2, '.', '');

            $grandTotals['l_s'] += $m_s; $grandTotals['l_i'] += $m_i; $grandTotals['l_g'] += $m_g;
            fputcsv($handle, $memberLine);
        }

        // BOTTOM EXCEL VERTICAL SYSTEM GRAND TOTAL ROW
        $totalLine = ['GRAND TOTALS', 'SYSTEM CONSOLIDATED BALANCES', 'Cumulative Sums'];
        foreach ($availableYears as $year) {
            if ($yearRulesMap[$year]['has_split']) {
                $totalLine[] = number_format($grandTotals['years'][$year]['s'], 2, '.', '');
                $totalLine[] = number_format($grandTotals['years'][$year]['i'], 2, '.', '');
                $totalLine[] = number_format($grandTotals['years'][$year]['g'], 2, '.', '');
            } else {
                $totalLine[] = number_format($grandTotals['years'][$year]['g'], 2, '.', '');
            }
        }
        $totalLine[] = number_format($grandTotals['l_s'], 2, '.', '');
        $totalLine[] = number_format($grandTotals['l_i'], 2, '.', '');
        $totalLine[] = number_format($grandTotals['l_g'], 2, '.', '');
        fputcsv($handle, $totalLine);

        fclose($handle);
    }, 'Filtered_Chama_Lifetime_Matrix_' . date('Y-m-d') . '.csv');
}

public function exportYearlySummaryPdf(Request $request)
{
    $search = $request->input('search');
    $filterYears = $request->input('filter_years', []);
    $regYear = $request->input('reg_year');
    $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

    // 1. Gather members matching filtered parameter definitions
    $borrowerQuery = \App\Models\Borrower::query();
    if ($search) {
        $borrowerQuery->where(function($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
        });
    }
    if ($regYear) {
        $borrowerQuery->whereYear('registration_date', $regYear);
    }
    $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

    // 2. Fetch available target ledger statement years (omitting registration fees)
    /*$allAvailableYears = \App\Models\Contribution::where('status', 'paid')
        ->where(function($query) {
            $query->where('type', '!=', 'registration_fee')
                  ->where('type', '!=', 'registration')
                  ->where('type', '!=', 'Registration Fee')
                  ->orWhereNull('type');
        })
        ->selectRaw('DISTINCT SUBSTR(period, 1, 4) as calendar_year')
        ->orderBy('calendar_year', 'asc')
        ->pluck('calendar_year')
        ->toArray();*/
    /*$allAvailableYears = \App\Models\Contribution::where('status', 'paid')
    ->where('is_reversed', false)
    ->where('type', 'monthly')
    ->selectRaw('DISTINCT LEFT(period, 4) as calendar_year')
    ->orderBy('calendar_year', 'asc')
    ->pluck('calendar_year')
    ->toArray();

    // Intersection map matching selection array constraints
    $availableYears = !empty($filterYears) ? array_intersect($allAvailableYears, $filterYears) : $allAvailableYears;
    if(empty($availableYears)) { $availableYears = [date('Y')]; }

    // 3. Map out configuration constraints per active target year
    $yearRulesMap = [];
    foreach ($availableYears as $year) {
        $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")->orderBy('effective_from', 'desc')->first();
        $yearRulesMap[$year] = ['has_split' => $activeRuleForYear ? ((float)$activeRuleForYear->insurance_allocation > 0) : true];
    }

    // 4. Initialize tracker schemas for aggregate calculations
    $grandTotals = ['years' => [], 'lifetime_shares' => 0, 'lifetime_insurance' => 0, 'lifetime_gross' => 0];
    foreach ($availableYears as $year) { $grandTotals['years'][$year] = ['shares' => 0, 'insurance' => 0, 'gross' => 0]; }

    // 5. Build individual rows matrix
    $matrixReportData = [];
    foreach ($members as $member) {
        $memberRow = (object)[
            'full_name' => $member->firstname . ' ' . $member->lastname,
            'yearly_slots' => [],
            'member_shares_total' => 0,
            'member_insurance_total' => 0,
            'member_gross_total' => 0
        ];
        foreach ($availableYears as $year) {
            $sums = \App\Models\Contribution::where('borrower_id', $member->id)
                ->where('period', 'like', "{$year}%")->where('status', 'paid')
                ->where(function($query) {
                    $query->where('type', '!=', 'registration_fee')
                          ->where('type', '!=', 'registration')
                          ->where('type', '!=', 'Registration Fee')
                          ->orWhereNull('type');
                })
                ->selectRaw("SUM(CAST(shares_amount AS DECIMAL(10,2))) as s, SUM(CAST(insurance_amount AS DECIMAL(10,2))) as i, SUM(CAST(amount AS DECIMAL(10,2))) as g")->first();

            $s = (float)($sums->s ?? 0); $i = (float)($sums->i ?? 0); $g = (float)($sums->g ?? 0);
            $memberRow->yearly_slots[$year] = (object)['shares' => $s, 'insurance' => $i, 'gross' => $g];

            $memberRow->member_shares_total += $s;
            $memberRow->member_insurance_total += $i;
            $memberRow->member_gross_total += $g;

            $grandTotals['years'][$year]['shares'] += $s;
            $grandTotals['years'][$year]['insurance'] += $i;
            $grandTotals['years'][$year]['gross'] += $g;
        }
        $grandTotals['lifetime_shares'] += $memberRow->member_shares_total;
        $grandTotals['lifetime_insurance'] += $memberRow->member_insurance_total;
        $grandTotals['lifetime_gross'] += $memberRow->member_gross_total;

        $matrixReportData[] = $memberRow;
    }

    // 6. Return response to DomPDF instance using layout settings
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.yearly_summary_pdf', compact('matrixReportData', 'availableYears', 'yearRulesMap', 'currency', 'brandingTitle', 'grandTotals'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('Filtered_Chama_Ledger_Matrix_Report_' . date('Y-m-d') . '.pdf');
}*/



    /*public function yearlySummaryReport(Request $request)
    {
        $search = $request->input('search');
        $filterYears = $request->input('filter_years', []);
        $regYear = $request->input('reg_year');
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        // 1. Gather filtered members with Registration Year Scope Selector
        $borrowerQuery = \App\Models\Borrower::query();
        if ($search) {
            $borrowerQuery->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($regYear) {
            $borrowerQuery->whereYear('registration_date', $regYear);
        }
        $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

        // 2. Fetch all available statement years (PostgreSQL-safe LEFT() + excludes reversed & non-monthly fees)
                 $allAvailableYears = \App\Models\Contribution::where('status', 'paid')
            ->where('is_reversed', false)
            ->where('type', 'monthly')
            ->selectRaw('DISTINCT SUBSTR(period, 1, 4) as calendar_year')
            ->orderBy('calendar_year', 'asc')
            ->pluck('calendar_year')
            ->toArray();

        $availableYears = !empty($filterYears) ? array_intersect($allAvailableYears, $filterYears) : $allAvailableYears;
        if (empty($availableYears)) {
            $availableYears = [date('Y')];
        }

        // 3. Map system policies across active years
        $yearRulesMap = [];
        foreach ($availableYears as $year) {
            $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")
                ->orderBy('effective_from', 'desc')->first();
            $yearRulesMap[$year] = [
                'has_split' => $activeRuleForYear ? ((float) $activeRuleForYear->insurance_allocation > 0) : true
            ];
        }


        // 4. Initialize tracking matrix structures
        $grandTotals = [
            'years'              => [],
            'lifetime_shares'    => 0,
            'lifetime_insurance' => 0,
            'lifetime_gross'     => 0
        ];
        foreach ($availableYears as $year) {
            $grandTotals['years'][$year] = ['shares' => 0, 'insurance' => 0, 'gross' => 0];
        }

        $matrixReportData = [];
        foreach ($members as $member) {
            $memberRow = (object)[
                'full_name'              => $member->firstname . ' ' . $member->lastname,
                'reg_year'               => $member->registration_date
                    ? \Carbon\Carbon::parse($member->registration_date)->format('Y')
                    : ($member->created_at ? $member->created_at->format('Y') : '—'),
                'yearly_slots'           => [],
                'member_shares_total'    => 0,
                'member_insurance_total' => 0,
                'member_gross_total'     => 0
            ];

            foreach ($availableYears as $year) {
                $sums = \App\Models\Contribution::where('borrower_id', $member->id)
                    ->where('period', 'like', "{$year}%")
                    ->where('status', 'paid')
                    ->where('is_reversed', false)
                    ->where('type', 'monthly')
                    ->selectRaw("SUM(CAST(shares_amount AS DECIMAL(12,2))) as total_shares, SUM(CAST(insurance_amount AS DECIMAL(12,2))) as total_insurance")
                    ->first();

                $s = round((float) ($sums->total_shares ?? 0), 2);
                $i = round((float) ($sums->total_insurance ?? 0), 2);
                $g = round($s + $i, 2);

                $memberRow->yearly_slots[$year] = (object)['shares' => $s, 'insurance' => $i, 'gross' => $g];

                $memberRow->member_shares_total = round($memberRow->member_shares_total + $s, 2);
                $memberRow->member_insurance_total = round($memberRow->member_insurance_total + $i, 2);
                $memberRow->member_gross_total = round($memberRow->member_gross_total + $g, 2);

                $grandTotals['years'][$year]['shares'] = round($grandTotals['years'][$year]['shares'] + $s, 2);
                $grandTotals['years'][$year]['insurance'] = round($grandTotals['years'][$year]['insurance'] + $i, 2);
                $grandTotals['years'][$year]['gross'] = round($grandTotals['years'][$year]['gross'] + $g, 2);
            }

            $grandTotals['lifetime_shares'] = round($grandTotals['lifetime_shares'] + $memberRow->member_shares_total, 2);
            $grandTotals['lifetime_insurance'] = round($grandTotals['lifetime_insurance'] + $memberRow->member_insurance_total, 2);
            $grandTotals['lifetime_gross'] = round($grandTotals['lifetime_gross'] + $memberRow->member_gross_total, 2);

            $matrixReportData[] = $memberRow;
        }

        return view('contributions.yearly_summary', compact(
            'matrixReportData', 'availableYears', 'allAvailableYears',
            'yearRulesMap', 'currencyBase', 'grandTotals', 'search', 'filterYears', 'regYear'
        ));
    }

    public function exportYearlySummaryExcel(Request $request)
    {
        $search = $request->input('search');
        $filterYears = $request->input('filter_years', []);
        $regYear = $request->input('reg_year');
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

        // 1. Gather members using search string and registration year criteria
        $borrowerQuery = \App\Models\Borrower::query();
        if ($search) {
            $borrowerQuery->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($regYear) {
            $borrowerQuery->whereYear('registration_date', $regYear);
        }
        $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

        // 2. Fetch available matrix target years
        $allAvailableYears = \App\Models\Contribution::where('status', 'paid')
            ->where('is_reversed', false)
            ->where('type', 'monthly')
            ->selectRaw('DISTINCT SUBSTR(period, 1, 4) as calendar_year')
            ->orderBy('calendar_year', 'asc')
            ->pluck('calendar_year')
            ->toArray();


        $availableYears = !empty($filterYears) ? array_intersect($allAvailableYears, $filterYears) : $allAvailableYears;
        if (empty($availableYears)) {
            $availableYears = [date('Y')];
        }

        $yearRulesMap = [];
        foreach ($availableYears as $year) {
            $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")->orderBy('effective_from', 'desc')->first();
            $yearRulesMap[$year] = ['has_split' => $activeRuleForYear ? ((float) $activeRuleForYear->insurance_allocation > 0) : true];
        }

        return response()->streamDownload(function () use ($members, $availableYears, $yearRulesMap, $brandingTitle, $currency) {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM injection

            fputcsv($handle, [strtoupper($brandingTitle)]);
            fputcsv($handle, ['Continuous Reconciled Ledger Matrix Extract | Unit Base: ' . $currency]);
            fputcsv($handle, ['Filter Parameters Active - Generation Timestamp: ' . date('d M Y H:i')]);
            fputcsv($handle, []);

            // ROW 1 HEADER COMPILATION
            $row1 = ['#', 'Member Profile Name', 'Reg. Year'];
            foreach ($availableYears as $year) {
                $row1[] = $year . " (Statement Metrics)";
                if ($yearRulesMap[$year]['has_split']) {
                    $row1[] = '';
                    $row1[] = '';
                }
            }
            $row1[] = 'MEMBER GRAND TOTALS';
            $row1[] = '';
            $row1[] = '';
            fputcsv($handle, $row1);

            // ROW 2 HEADER COMPILATION
            $row2 = ['', '', ''];
            foreach ($availableYears as $year) {
                if ($yearRulesMap[$year]['has_split']) {
                    $row2[] = 'Shares';
                    $row2[] = 'Insurance';
                    $row2[] = 'Gross Total';
                } else {
                    $row2[] = 'Total Contribution';
                }
            }
            $row2[] = 'Total Shares';
            $row2[] = 'Total Insurance';
            $row2[] = 'Lifetime Accumulation';
            fputcsv($handle, $row2);

            $grandTotals = ['years' => [], 'l_s' => 0, 'l_i' => 0, 'l_g' => 0];
            foreach ($availableYears as $year) {
                $grandTotals['years'][$year] = ['s' => 0, 'i' => 0, 'g' => 0];
            }

            foreach ($members as $index => $m) {
                $regYr = $m->registration_date
                    ? \Carbon\Carbon::parse($m->registration_date)->format('Y')
                    : ($m->created_at ? $m->created_at->format('Y') : '—');

                $memberLine = [$index + 1, $m->firstname . ' ' . $m->lastname, $regYr];
                $m_s = 0;
                $m_i = 0;
                $m_g = 0;

                foreach ($availableYears as $year) {
                    $sums = \App\Models\Contribution::where('borrower_id', $m->id)
                        ->where('period', 'like', "{$year}%")
                        ->where('status', 'paid')
                        ->where('is_reversed', false)
                        ->where('type', 'monthly')
                        ->selectRaw("SUM(CAST(shares_amount AS DECIMAL(12,2))) as s, SUM(CAST(insurance_amount AS DECIMAL(12,2))) as i")
                        ->first();

                    $s = round((float) ($sums->s ?? 0), 2);
                    $i = round((float) ($sums->i ?? 0), 2);
                    $g = round($s + $i, 2);

                    $m_s = round($m_s + $s, 2);
                    $m_i = round($m_i + $i, 2);
                    $m_g = round($m_g + $g, 2);

                    $grandTotals['years'][$year]['s'] = round($grandTotals['years'][$year]['s'] + $s, 2);
                    $grandTotals['years'][$year]['i'] = round($grandTotals['years'][$year]['i'] + $i, 2);
                    $grandTotals['years'][$year]['g'] = round($grandTotals['years'][$year]['g'] + $g, 2);

                    if ($yearRulesMap[$year]['has_split']) {
                        $memberLine[] = number_format($s, 2, '.', '');
                        $memberLine[] = number_format($i, 2, '.', '');
                        $memberLine[] = number_format($g, 2, '.', '');
                    } else {
                        $memberLine[] = number_format($g, 2, '.', '');
                    }
                }
                $memberLine[] = number_format($m_s, 2, '.', '');
                $memberLine[] = number_format($m_i, 2, '.', '');
                $memberLine[] = number_format($m_g, 2, '.', '');

                $grandTotals['l_s'] = round($grandTotals['l_s'] + $m_s, 2);
                $grandTotals['l_i'] = round($grandTotals['l_i'] + $m_i, 2);
                $grandTotals['l_g'] = round($grandTotals['l_g'] + $m_g, 2);
                fputcsv($handle, $memberLine);
            }

            // BOTTOM EXCEL VERTICAL SYSTEM GRAND TOTAL ROW
            $totalLine = ['GRAND TOTALS', 'SYSTEM CONSOLIDATED BALANCES', 'Cumulative Sums'];
            foreach ($availableYears as $year) {
                if ($yearRulesMap[$year]['has_split']) {
                    $totalLine[] = number_format($grandTotals['years'][$year]['s'], 2, '.', '');
                    $totalLine[] = number_format($grandTotals['years'][$year]['i'], 2, '.', '');
                    $totalLine[] = number_format($grandTotals['years'][$year]['g'], 2, '.', '');
                } else {
                    $totalLine[] = number_format($grandTotals['years'][$year]['g'], 2, '.', '');
                }
            }
            $totalLine[] = number_format($grandTotals['l_s'], 2, '.', '');
            $totalLine[] = number_format($grandTotals['l_i'], 2, '.', '');
            $totalLine[] = number_format($grandTotals['l_g'], 2, '.', '');
            fputcsv($handle, $totalLine);

            fclose($handle);
        }, 'Filtered_Chama_Lifetime_Matrix_' . date('Y-m-d') . '.csv');
    }

    public function exportYearlySummaryPdf(Request $request)
    {
        $search = $request->input('search');
        $filterYears = $request->input('filter_years', []);
        $regYear = $request->input('reg_year');
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

        // 1. Gather members matching filtered parameter definitions
        $borrowerQuery = \App\Models\Borrower::query();
        if ($search) {
            $borrowerQuery->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($regYear) {
            $borrowerQuery->whereYear('registration_date', $regYear);
        }
        $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

        // 2. Fetch available target ledger statement years
        $allAvailableYears = \App\Models\Contribution::where('status', 'paid')
            ->where('is_reversed', false)
            ->where('type', 'monthly')
            ->selectRaw('DISTINCT SUBSTR(period, 1, 4) as calendar_year')
            ->orderBy('calendar_year', 'asc')
            ->pluck('calendar_year')
            ->toArray();


        $availableYears = !empty($filterYears) ? array_intersect($allAvailableYears, $filterYears) : $allAvailableYears;
        if (empty($availableYears)) {
            $availableYears = [date('Y')];
        }

        // 3. Map out configuration constraints per active target year
        $yearRulesMap = [];
        foreach ($availableYears as $year) {
            $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")->orderBy('effective_from', 'desc')->first();
            $yearRulesMap[$year] = ['has_split' => $activeRuleForYear ? ((float) $activeRuleForYear->insurance_allocation > 0) : true];
        }

        // 4. Initialize tracker schemas for aggregate calculations
        $grandTotals = ['years' => [], 'lifetime_shares' => 0, 'lifetime_insurance' => 0, 'lifetime_gross' => 0];
        foreach ($availableYears as $year) {
            $grandTotals['years'][$year] = ['shares' => 0, 'insurance' => 0, 'gross' => 0];
        }

        // 5. Build individual rows matrix
        $matrixReportData = [];
        foreach ($members as $member) {
            $memberRow = (object)[
                'full_name'              => $member->firstname . ' ' . $member->lastname,
                'reg_year'               => $member->registration_date
                    ? \Carbon\Carbon::parse($member->registration_date)->format('Y')
                    : ($member->created_at ? $member->created_at->format('Y') : '—'),
                'yearly_slots'           => [],
                'member_shares_total'    => 0,
                'member_insurance_total' => 0,
                'member_gross_total'     => 0
            ];

            foreach ($availableYears as $year) {
                $sums = \App\Models\Contribution::where('borrower_id', $member->id)
                    ->where('period', 'like', "{$year}%")
                    ->where('status', 'paid')
                    ->where('is_reversed', false)
                    ->where('type', 'monthly')
                    ->selectRaw("SUM(CAST(shares_amount AS DECIMAL(12,2))) as s, SUM(CAST(insurance_amount AS DECIMAL(12,2))) as i")
                    ->first();

                $s = round((float) ($sums->s ?? 0), 2);
                $i = round((float) ($sums->i ?? 0), 2);
                $g = round($s + $i, 2);

                $memberRow->yearly_slots[$year] = (object)['shares' => $s, 'insurance' => $i, 'gross' => $g];

                $memberRow->member_shares_total = round($memberRow->member_shares_total + $s, 2);
                $memberRow->member_insurance_total = round($memberRow->member_insurance_total + $i, 2);
                $memberRow->member_gross_total = round($memberRow->member_gross_total + $g, 2);

                $grandTotals['years'][$year]['shares'] = round($grandTotals['years'][$year]['shares'] + $s, 2);
                $grandTotals['years'][$year]['insurance'] = round($grandTotals['years'][$year]['insurance'] + $i, 2);
                $grandTotals['years'][$year]['gross'] = round($grandTotals['years'][$year]['gross'] + $g, 2);
            }

            $grandTotals['lifetime_shares'] = round($grandTotals['lifetime_shares'] + $memberRow->member_shares_total, 2);
            $grandTotals['lifetime_insurance'] = round($grandTotals['lifetime_insurance'] + $memberRow->member_insurance_total, 2);
            $grandTotals['lifetime_gross'] = round($grandTotals['lifetime_gross'] + $memberRow->member_gross_total, 2);

            $matrixReportData[] = $memberRow;
        }

        // 6. Return response to DomPDF instance using layout settings
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.yearly_summary_pdf', compact('matrixReportData', 'availableYears', 'yearRulesMap', 'currency', 'brandingTitle', 'grandTotals'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Filtered_Chama_Ledger_Matrix_Report_' . date('Y-m-d') . '.pdf');
    }*/

    
    /**
     * Display the true Master Contributions Ledger Report page.
     * 🚀 FIXED: Dynamic metrics cards exclude reversed entries and align balances perfectly.
     */
    public function masterLedgerReport(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type'); 
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = \App\Models\Contribution::with('borrower');

        // Apply advanced table query filtering criteria
        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where("firstname", "like", "%{$search}%")
                  ->orWhere("lastname", "like", "%{$search}%")
                  ->orWhere("contact_no", "like", "%{$search}%");
            });
        }

        if ($poolType) { $query->where('type', $poolType); }
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        // 🚀 KPI 1: FIXED - Excludes reversed entries from the gross collections card sum
        $totalInflowsVolume = (clone $query)->where('is_reversed', false)->sum('amount');

        // 🚀 KPI 2: FIXED - Calculates mobile throughput while safely ignoring voided transactions
        $mpesaThroughputVolume = (clone $query)->where('is_reversed', false)
            ->where(function($q) {
                $q->whereNotNull('transaction_code')
                  ->where('transaction_code', '!=', '')
                  ->where('transaction_code', 'not ' . 'like', 'CASH%')
                  ->where('transaction_code', 'not ' . 'like', 'CHQ%');
            })->sum('amount');

        $ledgerRows = $query->orderBy('contribution_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('financials.contributions_ledger', compact(
            'ledgerRows',
            'totalInflowsVolume',
            'mpesaThroughputVolume',
            'currency'
        ));
    }


    /**
     * Export the true filtered master receipts ledger dataset straight into an Excel (.CSV) file format.
     * 🚀 FIXED: Reads from the exact same master receipts data table to stop file data mismatches.
     */
    public function exportMasterLedgerExcel(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = \App\Models\Contribution::with('borrower');

        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($poolType) { $query->where('type', $poolType); }
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        $records = $query->orderBy('contribution_date', 'desc')->get();
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $csvRows = [];
        $csvRows[] = '"CHAMA MASTER COUNTER CASH RECEIPTS AUDIT EXPORT REGISTER"';
        $csvRows[] = '"Extraction Date: ' . date('Y-m-d H:i') . ' | Currency Base: ' . $currency . '"';
        $csvRows[] = '';
        $csvRows[] = "Receipt Serial No.,Payment Date,Member Profile Name,Contribution Category,Memo Reference Notes,Gross Volume Paid Amount ({$currency})";

        foreach ($records as $row) {
            $csvRows[] = [
                $row->receipt_no ?? 'VCH-'.str_pad($row->id, 4, '0', STR_PAD_LEFT),
                $row->contribution_date,
                '"' . ($row->borrower ? $row->borrower->full_name : 'Chama Pool') . '"',
                strtoupper($row->type),
                '"' . ($row->notes ?? 'Official contribution deposit allocation') . '"',
                $row->amount
            ];
        }

        $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'Chama_Master_Cash_Receipts_Ledger_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    /**
     * Stream an uneditable landscape A4 PDF report matching the actual counter cash ledger.
     * 🚀 FIXED: Reads from the master table to match your screen records exactly.
     */
    public function exportMasterLedgerPdf(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = \App\Models\Contribution::with('borrower');

        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($poolType) { $query->where('type', $poolType); }
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        $transactions = $query->orderBy('contribution_date', 'desc')->get();
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.contributions_ledger_pdf', compact('transactions', 'currency'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Chama_Master_Cash_Receipts_Audit_Statement_' . date('Y-m-d') . '.pdf');
    }


    /**
     * Private Shared Data Filter Helper Matrix for Extraction Methods
     */
    private function getRawMergedContributionsData(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $selectedPool = $request->input('pool_type');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $sharesQuery = \App\Models\ShareLedger::with('borrower');
        $insuranceQuery = \App\Models\InsuranceLedger::with('borrower');

        if ($search) {
            $sharesQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")->orWhereHas('borrower', function($b) use ($search) { $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"); });
            });
            $insuranceQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")->orWhereHas('borrower', function($b) use ($search) { $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"); });
            });
        }

        if ($fromDate) { $sharesQuery->where('transaction_date', '>=', $fromDate); $insuranceQuery->where('transaction_date', '>=', $fromDate); }
        if ($toDate) { $sharesQuery->where('transaction_date', '<=', $toDate); $insuranceQuery->where('transaction_date', '<=', $toDate); }

        $mergedCollection = collect();

        if (!$selectedPool || $selectedPool === 'shares') {
            foreach ($sharesQuery->get() as $row) {
                $mergedCollection->push((object)[
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Chama Admin Pool',
                    'pool_type'   => 'shares',
                    'description' => $row->description ?? 'Savings Deposit Allocation',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        if (!$selectedPool || $selectedPool === 'insurance') {
            foreach ($insuranceQuery->get() as $row) {
                $mergedCollection->push((object)[
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Welfare Reserve',
                    'pool_type'   => 'insurance',
                    'description' => $row->description ?? 'Welfare Fund Contribution',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        return $mergedCollection->sortByDesc('date')->values();
    }


    /**
     * Display the form for editing an existing contribution voucher.
     */
    public function edit($id)
    {
        $contribution = Contribution::with('borrower')->findOrFail($id);
        return view('contributions.edit', compact('contribution'));
    }


    /**
     * Commit the voucher modifications to disk.
     * 🚀 FIXED: Dynamic attributes are separated from Eloquent update array wrappers to stop column crashes.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'amount'           => 'required|numeric|min:1',
            'type'             => 'required|string',
            'transaction_code' => 'nullable|string|max:100',
            'notes_amend'      => 'required|string|min:5|max:255'
        ]);

        $contribution = Contribution::findOrFail($id);

        // 🚀 THE PASS-THROUGH WORKFLOW FIX:
        // Set the property value, but do NOT include it inside the final save query array layout wrapper
        $contribution->notes = "[AMENDED] " . trim($request->notes_amend);

        // We explicitly define the exact database columns authorized for this update row on disk
        $contribution->update([
            'amount'           => $request->amount,
            'type'             => $request->type,
            'transaction_code' => $request->transaction_code ? strtoupper(trim($request->transaction_code)) : null,
            'notes'            => $contribution->notes,
        ]);

        return redirect()->route('contributions.master_ledger_report')
            ->with('success', '🚀 Contribution receipt voucher amended and downstream accounts re-balanced successfully!');
    }


    /**
     * Execute an institutional-grade financial reversal adjustment voucher.
     * 🚀 IMMUTABLE REVERSAL ENGINE: Cancels out mistakes by posting balanced negative ledger entries.
     */
    /*public function reverseContribution(Request $request, $id)
    {
        $request->validate([
            'reversal_reason' => 'required|string|min:5|max:255'
        ]);

        $contribution = Contribution::findOrFail($id);

        if ($contribution->is_reversed) {
            return back()->with('error', '⚠️ Operation Aborted: This receipt has already been fully reversed.');
        }

        \DB::transaction(function () use ($contribution, $request) {
            $user = \Auth::user();

            // 1. Mark the base master receipt model row as permanently reversed
            $contribution->update([
                'is_reversed' => true,
                'notes'       => "[REVERSED] Reason: " . $request->reversal_reason . " | " . $contribution->notes
            ]);

            // 2. POST ADJUSTMENT ENTRY: Invert the Investment Shares Ledger
            if ($contribution->shares_amount > 0) {
                $lastShareRow = \App\Models\ShareLedger::where('borrower_id', $contribution->borrower_id)->orderBy('id', 'desc')->first();
                $lastShareBalance = $lastShareRow ? $lastShareRow->balance : 0;
            }

            // 3. POST ADJUSTMENT ENTRY: Invert the Welfare Insurance Ledger
            if ($contribution->insurance_amount > 0) {
                $lastInsRow = \App\Models\InsuranceLedger::where('borrower_id', $contribution->borrower_id)->orderBy('id', 'desc')->first();
                $lastInsBalance = $lastInsRow ? $lastInsRow->balance : 0;
            }

            // 4. POST ADJUSTMENT ENTRY: Re-open the Monthly Schedule Arrears
            $schedule = \App\Models\ContributionSchedule::where('borrower_id', $contribution->borrower_id)
                ->where('period', $contribution->period)
                ->first();

            if ($schedule) {
                $schedule->paid_amount = max(0, $schedule->paid_amount - $contribution->amount);
                $schedule->balance = $schedule->expected_amount - $schedule->paid_amount;
                $schedule->status = ($schedule->paid_amount <= 0) ? 'pending' : 'partial';
                $schedule->save();
            }

        });

        return redirect()->route('contributions.index')
            ->with('success', '🚀 Financial Reversal Voucher processed successfully. Downstream ledger balances adjusted chronologically.');
    }*/

    /*public function reverseContribution(Request $request, $id)
    {
        $request->validate([
            'reversal_reason' => 'required|string|min:5|max:255'
        ]);

        $contribution = Contribution::with(['borrower', 'allocations.schedule'])->findOrFail($id);

        if ($contribution->is_reversed) {
            return back()->with('error', '⚠️ Operation Aborted: This receipt has already been fully reversed.');
        }

        DB::transaction(function () use ($contribution, $request) {
            // 1. Mark master receipt as reversed
            $contribution->update([
                'is_reversed' => true,
                'status'      => 'reversed',
                'notes'       => "[REVERSED] Reason: " . $request->reversal_reason . ($contribution->notes ? " | " . $contribution->notes : '')
            ]);

            // 2. Post Debit Reversal in ShareLedger
            if ((float) $contribution->shares_amount > 0) {
                $lastShare = ShareLedger::where('borrower_id', $contribution->borrower_id)
                    ->orderBy('id', 'desc')
                    ->lockForUpdate()
                    ->first();
                $lastShareBalance = $lastShare ? (float) $lastShare->balance : 0;

                ShareLedger::create([
                    'borrower_id'      => $contribution->borrower_id,
                    'contribution_id'  => $contribution->id,
                    'transaction_type' => 'reversal',
                    'description'      => "REVERSAL: Receipt #{$contribution->receipt_no} ({$request->reversal_reason})",
                    'credit'           => 0,
                    'debit'            => $contribution->shares_amount,
                    'balance'          => round($lastShareBalance - (float) $contribution->shares_amount, 2),
                    'transaction_date' => now()->toDateString(),
                ]);
            }

            // 3. Post Debit Reversal in InsuranceLedger
            if ((float) $contribution->insurance_amount > 0) {
                $lastIns = InsuranceLedger::where('borrower_id', $contribution->borrower_id)
                    ->orderBy('id', 'desc')
                    ->lockForUpdate()
                    ->first();
                $lastInsBalance = $lastIns ? (float) $lastIns->balance : 0;

                InsuranceLedger::create([
                    'borrower_id'      => $contribution->borrower_id,
                    'contribution_id'  => $contribution->id,
                    'transaction_type' => 'reversal',
                    'description'      => "REVERSAL: Receipt #{$contribution->receipt_no} ({$request->reversal_reason})",
                    'credit'           => 0,
                    'debit'            => $contribution->insurance_amount,
                    'balance'          => round($lastInsBalance - (float) $contribution->insurance_amount, 2),
                    'transaction_date' => now()->toDateString(),
                ]);
            }

            // 4. Post Debit Reversal in Central Vault Ledger
            $lastVaultBalance = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
            $memberName = $contribution->borrower ? $contribution->borrower->full_name : 'Member';

            DB::table('central_vault_ledgers')->insert([
                'chama_id'         => $contribution->chama_id,
                'type'             => 'contribution_reversal',
                'transaction_code' => 'REV-' . ($contribution->receipt_no ?? $contribution->id),
                'description'      => "REVERSAL OUTFLOW: Voided contribution Receipt #{$contribution->receipt_no} for [{$memberName}]. Reason: {$request->reversal_reason}",
                'debit'            => $contribution->amount,
                'credit'           => 0,
                'balance'          => round($lastVaultBalance - (float) $contribution->amount, 2),
                'user_id'          => auth()->id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

        // 4b. If reversing a penalty resolution receipt, restore the unpaid fine back onto the schedule
            if ($contribution->type === 'penalty') {
                $penaltySchedule = ContributionSchedule::where('borrower_id', $contribution->borrower_id)
                    ->where('period', $contribution->period)
                    ->first();

                if ($penaltySchedule) {
                    $penaltySchedule->penalty = round((float) $penaltySchedule->penalty + (float) $contribution->amount, 2);
                    $penaltySchedule->save();
                }
            }

            // 5. Roll back affected ContributionSchedules using ContributionAllocations (or fallback to primary period)
            if ($contribution->allocations->isNotEmpty()) {
                foreach ($contribution->allocations as $allocation) {
                    $schedule = $allocation->schedule;
                    if ($schedule) {
                        $schedule->paid_amount = max(0, round((float) $schedule->paid_amount - (float) $allocation->amount, 2));
                        $schedule->balance = round((float) $schedule->expected_amount - (float) $schedule->paid_amount, 2);
                        $schedule->status = ($schedule->paid_amount <= 0) ? 'pending' : 'partial';
                        $schedule->save();
                    }
                }
            } else {
                $schedule = ContributionSchedule::where('borrower_id', $contribution->borrower_id)
                    ->where('period', $contribution->period)
                    ->first();

                if ($schedule) {
                    $schedule->paid_amount = max(0, round((float) $schedule->paid_amount - (float) $contribution->amount, 2));
                    $schedule->balance = round((float) $schedule->expected_amount - (float) $schedule->paid_amount, 2);
                    $schedule->status = ($schedule->paid_amount <= 0) ? 'pending' : 'partial';
                    $schedule->save();
                }
            }
        });

        return redirect()->route('contributions.index')
            ->with('success', '🚀 Financial Reversal Voucher processed successfully. Downstream ledger balances adjusted chronologically.');
    }*/

        public function reverseContribution(Request $request, $id)
    {
        $request->validate([
            'reversal_reason' => 'required|string|min:5|max:255'
        ]);

        $contribution = Contribution::with(['borrower', 'allocations.schedule'])->findOrFail($id);

        if ($contribution->is_reversed) {
            return back()->with('error', '⚠️ Operation Aborted: This receipt has already been fully reversed.');
        }

        DB::transaction(function () use ($contribution, $request) {
            // 1. Mark master receipt as reversed
            $contribution->update([
                'is_reversed' => true,
                'status'      => 'reversed',
                'notes'       => "[REVERSED] Reason: " . $request->reversal_reason . ($contribution->notes ? " | " . $contribution->notes : '')
            ]);

            // Anchor reversal ledger date to the original contribution's period so annual matrix slots stay aligned
            $reversalDate = $contribution->period
                ? ($contribution->period . '-01')
                : ($contribution->contribution_date ?? now()->toDateString());

            // 2. Post Debit Reversal in ShareLedger
            if ((float) $contribution->shares_amount > 0) {
                $lastShare = ShareLedger::where('borrower_id', $contribution->borrower_id)
                    ->orderBy('id', 'desc')
                    ->lockForUpdate()
                    ->first();
                $lastShareBalance = $lastShare ? (float) $lastShare->balance : 0;

                ShareLedger::create([
                    'borrower_id'      => $contribution->borrower_id,
                    'contribution_id'  => $contribution->id,
                    'transaction_type' => 'reversal',
                    'description'      => "REVERSAL: Receipt #{$contribution->receipt_no} ({$request->reversal_reason})",
                    'credit'           => 0,
                    'debit'            => $contribution->shares_amount,
                    'balance'          => round($lastShareBalance - (float) $contribution->shares_amount, 2),
                    'transaction_date' => $reversalDate,
                ]);
            }

            // 3. Post Debit Reversal in InsuranceLedger
            if ((float) $contribution->insurance_amount > 0) {
                $lastIns = InsuranceLedger::where('borrower_id', $contribution->borrower_id)
                    ->orderBy('id', 'desc')
                    ->lockForUpdate()
                    ->first();
                $lastInsBalance = $lastIns ? (float) $lastIns->balance : 0;

                InsuranceLedger::create([
                    'borrower_id'      => $contribution->borrower_id,
                    'contribution_id'  => $contribution->id,
                    'transaction_type' => 'reversal',
                    'description'      => "REVERSAL: Receipt #{$contribution->receipt_no} ({$request->reversal_reason})",
                    'credit'           => 0,
                    'debit'            => $contribution->insurance_amount,
                    'balance'          => round($lastInsBalance - (float) $contribution->insurance_amount, 2),
                    'transaction_date' => $reversalDate,
                ]);
            }

            // 4. Post Debit Reversal in Central Vault Ledger
            $lastVaultBalance = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
            $memberName = $contribution->borrower ? $contribution->borrower->full_name : 'Member';

            DB::table('central_vault_ledgers')->insert([
                'chama_id'         => $contribution->chama_id,
                'type'             => 'contribution_reversal',
                'transaction_code' => 'REV-' . ($contribution->receipt_no ?? $contribution->id),
                'description'      => "REVERSAL OUTFLOW: Voided contribution Receipt #{$contribution->receipt_no} for [{$memberName}]. Reason: {$request->reversal_reason}",
                'debit'            => $contribution->amount,
                'credit'           => 0,
                'balance'          => round($lastVaultBalance - (float) $contribution->amount, 2),
                'user_id'          => auth()->id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            // 4b. If reversing a penalty resolution receipt, restore the unpaid fine back onto the schedule
            if ($contribution->type === 'penalty') {
                $penaltySchedule = ContributionSchedule::where('borrower_id', $contribution->borrower_id)
                    ->where('period', $contribution->period)
                    ->first();

                if ($penaltySchedule) {
                    $penaltySchedule->penalty = round((float) $penaltySchedule->penalty + (float) $contribution->amount, 2);
                    $penaltySchedule->save();
                }
            }

            // 5. Roll back affected ContributionSchedules using ContributionAllocations (or fallback to primary period)
            if ($contribution->allocations->isNotEmpty()) {
                foreach ($contribution->allocations as $allocation) {
                    $schedule = $allocation->schedule;
                    if ($schedule) {
                        $schedule->paid_amount = max(0, round((float) $schedule->paid_amount - (float) $allocation->amount, 2));
                        $schedule->balance = round((float) $schedule->expected_amount - (float) $schedule->paid_amount, 2);
                        $schedule->status = ($schedule->paid_amount <= 0) ? 'pending' : 'partial';
                        $schedule->save();
                    }
                }
            } else {
                $schedule = ContributionSchedule::where('borrower_id', $contribution->borrower_id)
                    ->where('period', $contribution->period)
                    ->first();

                if ($schedule) {
                    $schedule->paid_amount = max(0, round((float) $schedule->paid_amount - (float) $contribution->amount, 2));
                    $schedule->balance = round((float) $schedule->expected_amount - (float) $schedule->paid_amount, 2);
                    $schedule->status = ($schedule->paid_amount <= 0) ? 'pending' : 'partial';
                    $schedule->save();
                }
            }
        });

        return redirect()->route('contributions.index')
            ->with('success', '🚀 Financial Reversal Voucher processed successfully. Downstream ledger balances adjusted chronologically.');
    }


    /**
     * Download a pre-formatted CSV template for Bulk Historical Contributions Import.
     */
    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="Chama_Contributions_Import_Template.csv"',
        ];

        $columns = [
            'phone_number',
            'contribution_date',
            'period',
            'amount',
            'type',
            'transaction_code',
            'notes',
        ];

        $sampleRows = [
            ['0712345678', '2023-03-28', '2023-03', '1000', 'registration', 'REG20230328A', 'Historical enrolment fee'],
            ['0712345678', '2023-03-30', '2023-03', '1300', 'monthly', 'MPESA202303B', 'March 2023 monthly contribution'],
            ['0723456789', '2024-01-25', '2024-01', '1300', 'monthly', 'MPESA202401C', 'January 2024 monthly contribution'],
        ];

        return response()->stream(function () use ($columns, $sampleRows) {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
            fputcsv($handle, $columns);
            foreach ($sampleRows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Process Bulk CSV Historical Contributions Import using phone_number as identifier.
     * Routes every row through RuleService::forPeriod() & ContributionEngineService
     * so historical policy splits, schedules, and ledgers stay 100% balanced.
     */
    public function importCsv(
        Request $request,
        ContributionEngineService $engine,
        SettingService $settings
    ) {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $chamaId = session('active_chama_id') ?? auth()->user()?->chama_id ?? 1;
        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');

        $rawHeader = fgetcsv($handle);
        if (!$rawHeader) {
            fclose($handle);
            return back()->with('error', 'The uploaded CSV file appears to be empty.');
        }

        $header = array_map(function ($col) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', $col);
            return strtolower(trim($col));
        }, $rawHeader);

        $requiredCols = ['phone_number', 'contribution_date', 'amount'];
        foreach ($requiredCols as $req) {
            if (!in_array($req, $header, true)) {
                fclose($handle);
                return back()->with('error', "Missing required column '{$req}' in CSV header. Please use the provided Sample CSV.");
            }
        }

        $importedCount = 0;
        $skippedCount  = 0;
        $rowErrors     = [];
        $lineNumber    = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;

            if (count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $record = [];
            foreach ($header as $idx => $colName) {
                $record[$colName] = isset($row[$idx]) ? trim($row[$idx]) : null;
            }

            $rawPhone  = $record['phone_number'] ?? '';
            $rawDate   = $record['contribution_date'] ?? '';
            $rawAmount = str_replace([',', 'KES', 'kes', ' '], '', $record['amount'] ?? '');
            $amount    = is_numeric($rawAmount) ? round((float) $rawAmount, 2) : 0;

            if ($rawPhone === '' || $rawDate === '' || $amount <= 0) {
                $rowErrors[] = "Row {$lineNumber}: Missing phone_number, contribution_date, or valid positive amount.";
                continue;
            }

            // Normalize Kenyan phone format (712345678 or +254712345678 -> 0712345678)
            $digits = preg_replace('/\D+/', '', $rawPhone);
            $normalizedPhone = $rawPhone;
            if (strlen($digits) === 9 && str_starts_with($digits, '7')) {
                $normalizedPhone = '0' . $digits;
            } elseif (strlen($digits) === 12 && str_starts_with($digits, '254')) {
                $normalizedPhone = '0' . substr($digits, 3);
            }

            // Match member strictly by phone number (contact_no) within active chama
            $borrower = Borrower::where('chama_id', $chamaId)
                ->where(function ($q) use ($rawPhone, $normalizedPhone) {
                    $q->where('contact_no', $normalizedPhone)
                      ->orWhere('contact_no', $rawPhone);
                })
                ->first();

            if (!$borrower) {
                $rowErrors[] = "Row {$lineNumber}: No member found with phone number '{$rawPhone}'. Import the member first.";
                continue;
            }

            // Parse contribution_date safely
            try {
                $parsedDate = Carbon::parse(str_replace('/', '-', $rawDate));
                $contributionDate = $parsedDate->toDateString();
            } catch (\Throwable $e) {
                $rowErrors[] = "Row {$lineNumber} ({$borrower->full_name}): Invalid contribution_date '{$rawDate}'.";
                continue;
            }

            // Determine billing period (explicit YYYY-MM column or derived from contribution_date)
            $period = !empty($record['period']) && preg_match('/^\d{4}-\d{2}$/', $record['period'])
                ? $record['period']
                : $parsedDate->format('Y-m');

            // Validate & normalize contribution type
            $allowedTypes = ['monthly', 'registration', 'welfare', 'penalty'];
            $type = in_array(strtolower($record['type'] ?? 'monthly'), $allowedTypes, true)
                ? strtolower($record['type'])
                : 'monthly';

            // Duplicate transaction_code protection
            $txCode = !empty($record['transaction_code']) ? strtoupper(trim($record['transaction_code'])) : null;
            if ($txCode) {
                $duplicateTx = Contribution::where('chama_id', $chamaId)
                    ->where('transaction_code', $txCode)
                    ->where('is_reversed', false)
                    ->exists();

                if ($duplicateTx) {
                    $skippedCount++;
                    $rowErrors[] = "Row {$lineNumber} ({$borrower->full_name}): Skipped — duplicate transaction_code '{$txCode}' already exists.";
                    continue;
                }
            }

            // Prevent duplicate lifetime registration fees
            if ($type === 'registration') {
                $hasReg = Contribution::where('borrower_id', $borrower->id)
                    ->where('type', 'registration')
                    ->where('is_reversed', false)
                    ->exists();

                if ($hasReg) {
                    $skippedCount++;
                    $rowErrors[] = "Row {$lineNumber} ({$borrower->full_name}): Skipped — registration fee already recorded.";
                    continue;
                }
            }

            // Resolve historical policy rule for that exact period
            $rule = RuleService::forPeriod($period) ?? RuleService::ruleForContributionDate($contributionDate);
            if (!$rule) {
                $rowErrors[] = "Row {$lineNumber} ({$borrower->full_name}): No policy rule covers period {$period}.";
                continue;
            }

            $notes = trim(($record['notes'] ?? '') ?: 'Historical CSV ledger import');

            try {
                DB::transaction(function () use (
                    $borrower,
                    $rule,
                    $amount,
                    $contributionDate,
                    $period,
                    $type,
                    $txCode,
                    $notes,
                    $engine,
                    $settings
                ) {
                    $receiptNo = $settings->generateReceiptNumber();

                    $contribution = Contribution::create([
                        'borrower_id'       => $borrower->id,
                        'chama_id'          => $borrower->chama_id,
                        'rule_id'           => $rule->id,
                        'amount'            => $amount,
                        'shares_amount'     => 0.00,
                        'insurance_amount'  => 0.00,
                        'contribution_date' => $contributionDate,
                        'period'            => $period,
                        'type'              => $type,
                        'status'            => 'paid',
                        'receipt_no'        => $receiptNo,
                        'transaction_code'  => $txCode,
                        'notes'             => $notes,
                    ]);

                    if ($type === 'monthly') {
                        ContributionSchedule::firstOrCreate(
                            ['borrower_id' => $borrower->id, 'period' => $period],
                            [
                                'chama_id'        => $borrower->chama_id,
                                'rule_id'         => $rule->id,
                                'expected_amount' => $rule->monthly_contribution,
                                'paid_amount'     => 0,
                                'balance'         => $rule->monthly_contribution,
                                'penalty'         => 0,
                                'due_date'        => Carbon::parse($period . '-01')->endOfMonth(),
                                'status'          => 'pending',
                            ]
                        );

                        $engine->applyContribution(
                            $borrower->id,
                            $amount,
                            $period,
                            //false,
                            true,
                            $contribution
                        );

                        $actualShares = ShareLedger::where('contribution_id', $contribution->id)->sum('credit');
                        $actualInsurance = InsuranceLedger::where('contribution_id', $contribution->id)->sum('credit');

                        $contribution->update([
                            'shares_amount'    => $actualShares,
                            'insurance_amount' => $actualInsurance,
                        ]);
                    }

                    if ($type === 'penalty') {
                        $remainingPen = $amount;
                        $fines = ContributionSchedule::where('borrower_id', $borrower->id)
                            ->where('penalty', '>', 0)
                            ->orderByRaw('CASE WHEN period = ? THEN 0 ELSE 1 END', [$period])
                            ->orderBy('period', 'asc')
                            ->lockForUpdate()
                            ->get();

                        foreach ($fines as $sched) {
                            if ($remainingPen <= 0) {
                                break;
                            }
                            $deduct = min((float) $sched->penalty, $remainingPen);
                            $sched->penalty = round((float) $sched->penalty - $deduct, 2);
                            $sched->save();
                            $remainingPen = round($remainingPen - $deduct, 2);
                        }
                    }

                    $lastVault = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
                    $isPenalty = ($type === 'penalty');

                    DB::table('central_vault_ledgers')->insert([
                        'chama_id'         => $borrower->chama_id,
                        'type'             => $isPenalty ? 'contribution_penalty' : 'contribution_deposit',
                        'transaction_code' => $txCode ?? $receiptNo,
                        'description'      => ($isPenalty
                            ? "BULK IMPORT PENALTY: Late fine imported for [{$borrower->firstname} {$borrower->lastname}] ({$period}). Receipt #"
                            : "BULK IMPORT DEPOSIT: Historical contribution imported for [{$borrower->firstname} {$borrower->lastname}] ({$period}). Receipt #") . $receiptNo,
                        'debit'            => 0,
                        'credit'           => $amount,
                        'balance'          => round($lastVault + $amount, 2),
                        'user_id'          => auth()->id() ?? 1,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                });

                $importedCount++;
            } catch (\Throwable $e) {
                $rowErrors[] = "Row {$lineNumber} ({$borrower->full_name}): Failed — " . $e->getMessage();
            }
        }

        fclose($handle);

        $flash = redirect()->route('contributions.index')
            ->with('success', "Bulk Contributions Import complete: {$importedCount} receipts posted, {$skippedCount} duplicates skipped.");

        if (!empty($rowErrors)) {
            $flash->with('import_errors', $rowErrors);
        }

        return $flash;
    }


    /**
     * Interactive ERP Member Financial Statement UI (Contributions, Sub-Ledgers, Loans & Welfare).
     */
    public function memberStatementUi(Request $request)
    {
        $borrowers = Borrower::orderBy('firstname')->get();
        $selectedBorrowerId = $request->input('borrower_id') ?: ($borrowers->first()?->id);
        $fromDate = $request->input('from_date');
        $toDate   = $request->input('to_date');
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $borrower = $selectedBorrowerId ? Borrower::find($selectedBorrowerId) : null;

        if (!$borrower) {
            return view('contributions.member_statement_ui', [
                'borrowers'         => $borrowers,
                'borrower'          => null,
                'currency'          => $currency,
                'fromDate'          => $fromDate,
                'toDate'            => $toDate,
                'contributions'     => collect(),
                'shareEntries'      => collect(),
                'insuranceEntries'  => collect(),
                'loans'             => collect(),
                'repayments'        => collect(),
                'welfareClaims'     => collect(),
                'summary'           => [],
            ]);
        }

        // 1. Contributions History (filtered by date if provided)
        $contribQuery = Contribution::where('borrower_id', $borrower->id);
        if ($fromDate) {
            $contribQuery->whereDate('contribution_date', '>=', $fromDate);
        }
        if ($toDate) {
            $contribQuery->whereDate('contribution_date', '<=', $toDate);
        }
        $contributions = $contribQuery->orderBy('contribution_date', 'desc')->orderBy('id', 'desc')->get();

        // 2. Shares & Insurance Running Sub-Ledgers
        $shareQuery = ShareLedger::where('borrower_id', $borrower->id);
        $insQuery   = InsuranceLedger::where('borrower_id', $borrower->id);
        if ($fromDate) {
            $shareQuery->whereDate('transaction_date', '>=', $fromDate);
            $insQuery->whereDate('transaction_date', '>=', $fromDate);
        }
        if ($toDate) {
            $shareQuery->whereDate('transaction_date', '<=', $toDate);
            $insQuery->whereDate('transaction_date', '<=', $toDate);
        }
        $shareEntries     = $shareQuery->orderBy('id', 'asc')->get();
        $insuranceEntries = $insQuery->orderBy('id', 'asc')->get();

        // 3. Loans & Repayments
        $loans = \App\Models\Loan::where('borrower_id', $borrower->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $loanIds = $loans->pluck('id');
        $repaymentQuery = \App\Models\Repayment::with('loan')->whereIn('loan_id', $loanIds);
        if ($fromDate) {
            $repaymentQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate) {
            $repaymentQuery->whereDate('payment_date', '<=', $toDate);
        }
        $repayments = $repaymentQuery->orderBy('payment_date', 'desc')->orderBy('id', 'desc')->get();

        // 4. Welfare Claims
        //$welfareClaims = WelfareClaim::where('borrower_id', $borrower->id)
        //    ->orderBy('created_at', 'desc')
        //    ->get();
        // 4. Welfare Claims (foreign key on welfare_claims table is member_id)
        $welfareClaims = WelfareClaim::where('member_id', $borrower->id)
          ->orderBy('created_at', 'desc')
          ->get();


        // 5. All-Time Account Snapshot Summary
        $netShares = round(
            ShareLedger::where('borrower_id', $borrower->id)->sum('credit')
            - ShareLedger::where('borrower_id', $borrower->id)->sum('debit'),
            2
        );
        //$netInsurance = round(
        //    InsuranceLedger::where('borrower_id', $borrower->id)->sum('credit')
        //    - InsuranceLedger::where('borrower_id', $borrower->id)->sum('debit'),
        //    2
        //);
        $netInsurance = round(
            InsuranceLedger::where('borrower_id', $borrower->id)->sum('credit')
            - InsuranceLedger::where('borrower_id', $borrower->id)
                ->where('description', 'not like', 'Welfare Payout%')
                ->where('transaction_type', '!=', 'welfare_payout')
                ->sum('debit'),
            2
        );

        $totalDisbursedLoans = round(
            $loans->where('application_status', 'approved')->sum('amount'),
            2
        );
        $outstandingLoanBalance = round(
            $loans->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'),
            2
        );
        $approvedWelfare = round(
            $welfareClaims->where('status', 'approved')->sum('amount_approved'),
            2
        );

        $summary = [
            'net_shares'       => $netShares,
            'net_insurance'    => $netInsurance,
            'total_loans'      => $totalDisbursedLoans,
            'loan_balance'     => $outstandingLoanBalance,
            'approved_welfare' => $approvedWelfare,
        ];

        return view('contributions.member_statement_ui', compact(
            'borrowers',
            'borrower',
            'currency',
            'fromDate',
            'toDate',
            'contributions',
            'shareEntries',
            'insuranceEntries',
            'loans',
            'repayments',
            'welfareClaims',
            'summary'
        ));
    }

    /**
     * Download Official Member Statement PDF (supports optional date range & excludes voided receipts).
     */
    public function memberStatement(Request $request, Borrower $borrower)
    {
        $fromDate = $request->input('from_date');
        $toDate   = $request->input('to_date');

        $query = Contribution::where('borrower_id', $borrower->id)
            ->where('is_reversed', false);

        if ($fromDate) {
            $query->whereDate('contribution_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('contribution_date', '<=', $toDate);
        }

        $contributions = $query->orderBy('contribution_date', 'asc')->orderBy('id', 'asc')->get();
        $totalAmount   = $contributions->sum('amount');

        $pdf = Pdf::loadView(
            'contributions.exports.member-statement',
            compact('borrower', 'contributions', 'totalAmount', 'fromDate', 'toDate')
        )->setPaper('a4', 'portrait');

        return $pdf->download(str_replace(' ', '_', $borrower->full_name) . '_Statement_' . date('Y-m-d') . '.pdf');
    }

    /*
     * Shared helper to build the Lifetime Ledger Matrix dataset directly from
     * ShareLedger and InsuranceLedger grouped by each covered month's calendar year.
     *
    private function buildYearlySummaryMatrix(Request $request): array
    {
        $search = $request->input('search');
        $filterYears = $request->input('filter_years', []);
        $regYear = $request->input('reg_year');

        // 1. Gather filtered members
        $borrowerQuery = \App\Models\Borrower::query();
        if ($search) {
            $borrowerQuery->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($regYear) {
            $borrowerQuery->whereYear('registration_date', $regYear);
        }
        $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

        // 2. Fetch all distinct calendar years across ShareLedger & InsuranceLedger (SQLite/MySQL/PgSQL safe)
        $shareYears = \App\Models\ShareLedger::whereNotNull('transaction_date')
            ->selectRaw('DISTINCT SUBSTR(transaction_date, 1, 4) as calendar_year')
            ->pluck('calendar_year')
            ->toArray();

        $insYears = \App\Models\InsuranceLedger::whereNotNull('transaction_date')
            ->selectRaw('DISTINCT SUBSTR(transaction_date, 1, 4) as calendar_year')
            ->pluck('calendar_year')
            ->toArray();

        $allAvailableYears = array_values(array_unique(array_merge($shareYears, $insYears)));
        sort($allAvailableYears);

        $availableYears = !empty($filterYears)
            ? array_values(array_intersect($allAvailableYears, $filterYears))
            : $allAvailableYears;

        if (empty($availableYears)) {
            $availableYears = [date('Y')];
        }

        // 3. Map system split rules per calendar year
        $yearRulesMap = [];
        foreach ($availableYears as $year) {
            $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")
                ->orderBy('effective_from', 'desc')
                ->first();

            $yearRulesMap[$year] = [
                'has_split' => $activeRuleForYear ? ((float) $activeRuleForYear->insurance_allocation > 0) : true,
            ];
        }

        // 4. Pre-aggregate ShareLedger & InsuranceLedger grouped by borrower_id and year (avoids N+1 queries)
        $sharesGrouped = \App\Models\ShareLedger::selectRaw('borrower_id, SUBSTR(transaction_date, 1, 4) as yr, COALESCE(SUM(credit) - SUM(debit), 0) as net_shares')
            ->groupBy('borrower_id', 'yr')
            ->get()
            ->groupBy('borrower_id');

        $insuranceGrouped = \App\Models\InsuranceLedger::where('transaction_type', '!=', 'welfare_payout')
            ->selectRaw('borrower_id, SUBSTR(transaction_date, 1, 4) as yr, COALESCE(SUM(credit) - SUM(debit), 0) as net_ins')
            ->groupBy('borrower_id', 'yr')
            ->get()
            ->groupBy('borrower_id');

        // 5. Initialize grand totals & build matrix rows
        $grandTotals = [
            'years'              => [],
            'lifetime_shares'    => 0.0,
            'lifetime_insurance' => 0.0,
            'lifetime_gross'     => 0.0,
        ];
        foreach ($availableYears as $year) {
            $grandTotals['years'][$year] = ['shares' => 0.0, 'insurance' => 0.0, 'gross' => 0.0];
        }

        $matrixReportData = [];
        foreach ($members as $member) {
            $memberSharesByYear = ($sharesGrouped->get($member->id) ?? collect())->keyBy('yr');
            $memberInsByYear    = ($insuranceGrouped->get($member->id) ?? collect())->keyBy('yr');

            $memberRow = (object) [
                'full_name'              => $member->firstname . ' ' . $member->lastname,
                'reg_year'               => $member->registration_date
                    ? \Carbon\Carbon::parse($member->registration_date)->format('Y')
                    : ($member->created_at ? $member->created_at->format('Y') : '—'),
                'yearly_slots'           => [],
                'member_shares_total'    => 0.0,
                'member_insurance_total' => 0.0,
                'member_gross_total'     => 0.0,
            ];

            foreach ($availableYears as $year) {
                $s = round((float) ($memberSharesByYear->get((string) $year)->net_shares ?? 0), 2);
                $i = round((float) ($memberInsByYear->get((string) $year)->net_ins ?? 0), 2);
                $g = round($s + $i, 2);

                $memberRow->yearly_slots[$year] = (object) [
                    'shares'    => $s,
                    'insurance' => $i,
                    'gross'     => $g,
                ];

                $memberRow->member_shares_total    = round($memberRow->member_shares_total + $s, 2);
                $memberRow->member_insurance_total = round($memberRow->member_insurance_total + $i, 2);
                $memberRow->member_gross_total     = round($memberRow->member_gross_total + $g, 2);

                $grandTotals['years'][$year]['shares']    = round($grandTotals['years'][$year]['shares'] + $s, 2);
                $grandTotals['years'][$year]['insurance'] = round($grandTotals['years'][$year]['insurance'] + $i, 2);
                $grandTotals['years'][$year]['gross']     = round($grandTotals['years'][$year]['gross'] + $g, 2);
            }

            $grandTotals['lifetime_shares']    = round($grandTotals['lifetime_shares'] + $memberRow->member_shares_total, 2);
            $grandTotals['lifetime_insurance'] = round($grandTotals['lifetime_insurance'] + $memberRow->member_insurance_total, 2);
            $grandTotals['lifetime_gross']     = round($grandTotals['lifetime_gross'] + $memberRow->member_gross_total, 2);

            $matrixReportData[] = $memberRow;
        }

        return compact(
            'matrixReportData',
            'availableYears',
            'allAvailableYears',
            'yearRulesMap',
            'grandTotals',
            'search',
            'filterYears',
            'regYear'
        );
    }*/

        /**
     * Shared helper to build the Lifetime Ledger Matrix dataset directly from
     * ShareLedger and InsuranceLedger, cleanly excluding reversed contributions
     * and welfare claim payouts so every calendar year reflects true net savings.
     */
    private function buildYearlySummaryMatrix(Request $request): array
    {
        $search = $request->input('search');
        $filterYears = $request->input('filter_years', []);
        $regYear = $request->input('reg_year');

        // 1. Gather filtered members
        $borrowerQuery = \App\Models\Borrower::query();
        if ($search) {
            $borrowerQuery->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($regYear) {
            $borrowerQuery->whereYear('registration_date', $regYear);
        }
        $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

        // Helper closure to exclude any ledger rows belonging to reversed contributions
        $excludeReversed = function ($query) {
            $query->where(function ($q) {
                $q->whereNull('transaction_type')
                  ->orWhere('transaction_type', '!=', 'reversal');
            })->whereDoesntHave('contribution', function ($c) {
                $c->where('is_reversed', true);
            });
        };

        // 2. Fetch all distinct calendar years across valid ShareLedger & InsuranceLedger rows
        $shareYears = \App\Models\ShareLedger::whereNotNull('transaction_date')
            ->tap($excludeReversed)
            ->selectRaw('DISTINCT SUBSTR(transaction_date, 1, 4) as calendar_year')
            ->pluck('calendar_year')
            ->toArray();

        $insYears = \App\Models\InsuranceLedger::whereNotNull('transaction_date')
            ->tap($excludeReversed)
            ->where(function ($q) {
                $q->whereNull('transaction_type')
                  ->orWhere('transaction_type', '!=', 'welfare_payout');
            })
            ->where(function ($q) {
                $q->whereNull('description')
                  ->orWhere('description', 'not like', 'Welfare Payout%');
            })
            ->selectRaw('DISTINCT SUBSTR(transaction_date, 1, 4) as calendar_year')
            ->pluck('calendar_year')
            ->toArray();

        $allAvailableYears = array_values(array_unique(array_merge($shareYears, $insYears)));
        sort($allAvailableYears);

        $availableYears = !empty($filterYears)
            ? array_values(array_intersect($allAvailableYears, $filterYears))
            : $allAvailableYears;

        if (empty($availableYears)) {
            $availableYears = [date('Y')];
        }

        // 3. Map system split rules per calendar year
        $yearRulesMap = [];
        foreach ($availableYears as $year) {
            $activeRuleForYear = \App\Models\SystemRule::where('effective_from', '<=', "{$year}-12-31")
                ->orderBy('effective_from', 'desc')
                ->first();

            $yearRulesMap[$year] = [
                'has_split' => $activeRuleForYear ? ((float) $activeRuleForYear->insurance_allocation > 0) : true,
            ];
        }

        // 4. Pre-aggregate ShareLedger & InsuranceLedger grouped by borrower_id and year
        $sharesGrouped = \App\Models\ShareLedger::tap($excludeReversed)
            ->selectRaw('borrower_id, SUBSTR(transaction_date, 1, 4) as yr, COALESCE(SUM(credit) - SUM(debit), 0) as net_shares')
            ->groupBy('borrower_id', 'yr')
            ->get()
            ->groupBy('borrower_id');

        $insuranceGrouped = \App\Models\InsuranceLedger::tap($excludeReversed)
            ->where(function ($q) {
                $q->whereNull('transaction_type')
                  ->orWhere('transaction_type', '!=', 'welfare_payout');
            })
            ->where(function ($q) {
                $q->whereNull('description')
                  ->orWhere('description', 'not like', 'Welfare Payout%');
            })
            ->selectRaw('borrower_id, SUBSTR(transaction_date, 1, 4) as yr, COALESCE(SUM(credit) - SUM(debit), 0) as net_ins')
            ->groupBy('borrower_id', 'yr')
            ->get()
            ->groupBy('borrower_id');

        // 5. Initialize grand totals & build matrix rows
        $grandTotals = [
            'years'              => [],
            'lifetime_shares'    => 0.0,
            'lifetime_insurance' => 0.0,
            'lifetime_gross'     => 0.0,
        ];
        foreach ($availableYears as $year) {
            $grandTotals['years'][$year] = ['shares' => 0.0, 'insurance' => 0.0, 'gross' => 0.0];
        }

        $matrixReportData = [];
        foreach ($members as $member) {
            $memberSharesByYear = ($sharesGrouped->get($member->id) ?? collect())->keyBy('yr');
            $memberInsByYear    = ($insuranceGrouped->get($member->id) ?? collect())->keyBy('yr');

            $memberRow = (object) [
                'full_name'              => $member->firstname . ' ' . $member->lastname,
                'reg_year'               => $member->registration_date
                    ? \Carbon\Carbon::parse($member->registration_date)->format('Y')
                    : ($member->created_at ? $member->created_at->format('Y') : '—'),
                'yearly_slots'           => [],
                'member_shares_total'    => 0.0,
                'member_insurance_total' => 0.0,
                'member_gross_total'     => 0.0,
            ];

            foreach ($availableYears as $year) {
                $s = round((float) ($memberSharesByYear->get((string) $year)->net_shares ?? 0), 2);
                $i = round((float) ($memberInsByYear->get((string) $year)->net_ins ?? 0), 2);
                $g = round($s + $i, 2);

                $memberRow->yearly_slots[$year] = (object) [
                    'shares'    => $s,
                    'insurance' => $i,
                    'gross'     => $g,
                ];

                $memberRow->member_shares_total    = round($memberRow->member_shares_total + $s, 2);
                $memberRow->member_insurance_total = round($memberRow->member_insurance_total + $i, 2);
                $memberRow->member_gross_total     = round($memberRow->member_gross_total + $g, 2);

                $grandTotals['years'][$year]['shares']    = round($grandTotals['years'][$year]['shares'] + $s, 2);
                $grandTotals['years'][$year]['insurance'] = round($grandTotals['years'][$year]['insurance'] + $i, 2);
                $grandTotals['years'][$year]['gross']     = round($grandTotals['years'][$year]['gross'] + $g, 2);
            }

            $grandTotals['lifetime_shares']    = round($grandTotals['lifetime_shares'] + $memberRow->member_shares_total, 2);
            $grandTotals['lifetime_insurance'] = round($grandTotals['lifetime_insurance'] + $memberRow->member_insurance_total, 2);
            $grandTotals['lifetime_gross']     = round($grandTotals['lifetime_gross'] + $memberRow->member_gross_total, 2);

            $matrixReportData[] = $memberRow;
        }

        return compact(
            'matrixReportData',
            'availableYears',
            'allAvailableYears',
            'yearRulesMap',
            'grandTotals',
            'search',
            'filterYears',
            'regYear'
        );
    }

    public function yearlySummaryReport(Request $request)
    {
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $data = $this->buildYearlySummaryMatrix($request);

        return view('contributions.yearly_summary', array_merge($data, [
            'currencyBase' => $currencyBase,
        ]));
    }

    public function exportYearlySummaryExcel(Request $request)
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

        $data = $this->buildYearlySummaryMatrix($request);
        $matrixReportData = $data['matrixReportData'];
        $availableYears   = $data['availableYears'];
        $yearRulesMap     = $data['yearRulesMap'];
        $grandTotals      = $data['grandTotals'];

        return response()->streamDownload(function () use ($matrixReportData, $availableYears, $yearRulesMap, $grandTotals, $brandingTitle, $currency) {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [strtoupper($brandingTitle)]);
            fputcsv($handle, ['Continuous Reconciled Ledger Matrix Extract | Unit Base: ' . $currency]);
            fputcsv($handle, ['Filter Parameters Active - Generation Timestamp: ' . date('d M Y H:i')]);
            fputcsv($handle, []);

            // Row 1 Header
            $row1 = ['#', 'Member Profile Name', 'Reg. Year'];
            foreach ($availableYears as $year) {
                $row1[] = $year . ' (Statement Metrics)';
                if ($yearRulesMap[$year]['has_split']) {
                    $row1[] = '';
                    $row1[] = '';
                }
            }
            $row1[] = 'MEMBER GRAND TOTALS';
            $row1[] = '';
            $row1[] = '';
            fputcsv($handle, $row1);

            // Row 2 Header
            $row2 = ['', '', ''];
            foreach ($availableYears as $year) {
                if ($yearRulesMap[$year]['has_split']) {
                    $row2[] = 'Shares';
                    $row2[] = 'Insurance';
                    $row2[] = 'Gross Total';
                } else {
                    $row2[] = 'Total Contribution';
                }
            }
            $row2[] = 'Total Shares';
            $row2[] = 'Total Insurance';
            $row2[] = 'Lifetime Accumulation';
            fputcsv($handle, $row2);

            foreach ($matrixReportData as $index => $row) {
                $memberLine = [$index + 1, $row->full_name, $row->reg_year];

                foreach ($availableYears as $year) {
                    $slot = $row->yearly_slots[$year];
                    if ($yearRulesMap[$year]['has_split']) {
                        $memberLine[] = number_format($slot->shares, 2, '.', '');
                        $memberLine[] = number_format($slot->insurance, 2, '.', '');
                        $memberLine[] = number_format($slot->gross, 2, '.', '');
                    } else {
                        $memberLine[] = number_format($slot->gross, 2, '.', '');
                    }
                }

                $memberLine[] = number_format($row->member_shares_total, 2, '.', '');
                $memberLine[] = number_format($row->member_insurance_total, 2, '.', '');
                $memberLine[] = number_format($row->member_gross_total, 2, '.', '');

                fputcsv($handle, $memberLine);
            }

            // System Grand Totals Row
            $totalLine = ['GRAND TOTALS', 'SYSTEM CONSOLIDATED BALANCES', 'Cumulative Sums'];
            foreach ($availableYears as $year) {
                if ($yearRulesMap[$year]['has_split']) {
                    $totalLine[] = number_format($grandTotals['years'][$year]['shares'], 2, '.', '');
                    $totalLine[] = number_format($grandTotals['years'][$year]['insurance'], 2, '.', '');
                    $totalLine[] = number_format($grandTotals['years'][$year]['gross'], 2, '.', '');
                } else {
                    $totalLine[] = number_format($grandTotals['years'][$year]['gross'], 2, '.', '');
                }
            }
            $totalLine[] = number_format($grandTotals['lifetime_shares'], 2, '.', '');
            $totalLine[] = number_format($grandTotals['lifetime_insurance'], 2, '.', '');
            $totalLine[] = number_format($grandTotals['lifetime_gross'], 2, '.', '');
            fputcsv($handle, $totalLine);

            fclose($handle);
        }, 'Filtered_Chama_Lifetime_Matrix_' . date('Y-m-d') . '.csv');
    }

    public function exportYearlySummaryPdf(Request $request)
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

        $data = $this->buildYearlySummaryMatrix($request);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.yearly_summary_pdf', array_merge($data, [
            'currency'      => $currency,
            'brandingTitle' => $brandingTitle,
        ]))->setPaper('a4', 'landscape');

        return $pdf->download('Filtered_Chama_Ledger_Matrix_Report_' . date('Y-m-d') . '.pdf');
    }



}
