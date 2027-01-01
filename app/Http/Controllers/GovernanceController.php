<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Meeting;
use App\Models\MeetingActionItem;
use App\Models\MeetingAttendance;
use App\Models\MeetingResolution;
use App\Models\Setting;
use App\Services\AuditTrailService;
use App\Services\RuleService;
use App\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GovernanceController extends Controller
{
    /**
     * Governance & Sittings Command Hub (/governance)
     */
    public function index(Request $request)
    {
        $statusFilter = $request->input('status');
        $typeFilter   = $request->input('meeting_type');
        $search       = $request->input('search');

        $query = Meeting::with(['chairperson', 'secretary'])
            ->withCount([
                'attendances as present_count' => fn($q) => $q->whereIn('status', ['present', 'late']),
                'resolutions',
                'actionItems as pending_actions_count' => fn($q) => $q->where('status', '!=', 'completed'),
            ]);

        if ($statusFilter && $statusFilter !== 'ALL') {
            $query->where('status', $statusFilter);
        }

        if ($typeFilter && $typeFilter !== 'ALL') {
            $query->where('meeting_type', $typeFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('sitting_number', 'like', "%{$search}%")
                  ->orWhere('venue_or_link', 'like', "%{$search}%");
            });
        }

        $meetings = $query->orderByDesc('meeting_date')->orderByDesc('id')->paginate(10)->withQueryString();

        // KPI Metrics
        $totalSittings      = Meeting::count();
        $upcomingSittings   = Meeting::whereIn('status', ['scheduled', 'in_progress'])->count();
        $openActionItems    = MeetingActionItem::where('status', '!=', 'completed')->count();
        $unpaidFinesTotal   = round(
            MeetingAttendance::whereIn('fine_status', ['unpaid', 'partial'])
                ->selectRaw('COALESCE(SUM(fine_amount - fine_paid), 0) as due')
                ->value('due') ?? 0,
            2
        );

        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $activeRule = RuleService::current();

        return view('governance.index', compact(
            'meetings',
            'totalSittings',
            'upcomingSittings',
            'openActionItems',
            'unpaidFinesTotal',
            'currency',
            'activeRule'
        ));
    }

    /**
     * Show form to schedule a new Sitting.
     */
    public function create()
    {
        $activeMembers = Borrower::where('borrower_status', 'active')
            ->orderBy('firstname')
            ->get();

        $activeRule = RuleService::current();
        $quorumPct  = (int) ($activeRule->quorum_percentage ?? 50);
        $suggestedQuorum = max(1, (int) ceil(($activeMembers->count() * $quorumPct) / 100));

        $year = date('Y');
        $nextSeq = Meeting::whereYear('meeting_date', $year)->count() + 1;
        $suggestedSittingNo = 'SIT-' . $year . '-' . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        return view('governance.create', compact(
            'activeMembers',
            'suggestedQuorum',
            'quorumPct',
            'suggestedSittingNo',
            'activeRule'
        ));
    }

    /**
     * Store a newly scheduled Sitting and seed initial roll call for active members.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'sitting_number'  => 'required|string|max:50',
            'title'           => 'required|string|max:255',
            'meeting_type'    => 'required|string|in:regular,agm,sgm,committee,emergency',
            'meeting_date'    => 'required|date',
            'start_time'      => 'nullable',
            'end_time'        => 'nullable',
            'location_type'   => 'required|string|in:physical,virtual,hybrid',
            'venue_or_link'   => 'nullable|string|max:255',
            //'quorum_required' => 'required|integer|min:1',
            'chairperson_id'  => 'nullable|exists:borrowers,id',
            'secretary_id'    => 'nullable|exists:borrowers,id',
            'agenda'          => 'nullable|string',
        ]);

        $chamaId = session('active_chama_id') ?? auth()->user()?->chama_id ?? 1;

        // Replace 'quorum_required' => 'required|integer|min:1', in store() validation with nothing,
        // and inside store() before Meeting::create():
        $activeMembers = Borrower::where('borrower_status', 'active')->get();
        $activeRule    = RuleService::forPeriod(\Carbon\Carbon::parse($data['meeting_date'])->format('Y-m')) ?? RuleService::current();
        $quorumPct     = (int) ($activeRule->quorum_percentage ?? 50);
        $data['quorum_required'] = max(1, (int) ceil(($activeMembers->count() * $quorumPct) / 100));

        $meeting = DB::transaction(function () use ($data, $chamaId) {
            $meeting = Meeting::create([
                ...$data,
                'chama_id'   => $chamaId,
                'status'     => 'scheduled',
                'created_by' => Auth::id(),
            ]);

            // Pre-populate attendance roll call with all active members
            $activeMembers = Borrower::where('borrower_status', 'active')->get();
            foreach ($activeMembers as $member) {
                MeetingAttendance::create([
                    'meeting_id'  => $meeting->id,
                    'borrower_id' => $member->id,
                    'status'      => 'present',
                    'fine_amount' => 0,
                    'fine_paid'   => 0,
                    'fine_status' => 'none',
                ]);
            }

            AuditTrailService::log(
                'system',
                'meeting_scheduled',
                "Scheduled sitting [{$meeting->sitting_number}] - {$meeting->title} for {$meeting->meeting_date->format('d M Y')}.",
                $meeting,
                null,
                $meeting->toArray()
            );

            return $meeting;
        });

        return redirect()->route('governance.show', $meeting)
            ->with('success', "Sitting [{$meeting->sitting_number}] scheduled and roll call roster initialized.");
    }

    /**
     * Show Sitting Dossier (Roll Call, Minutes, Resolutions, Action Items & Finalization).
     */
    public function show(Meeting $meeting)
    {
        $meeting->load([
            'attendances.borrower',
            'attendances.contribution',
            'resolutions.proposer',
            'resolutions.seconder',
            'actionItems.assignee',
            'chairperson',
            'secretary',
            'creator',
        ]);

        // Ensure any newly added active members appear if sitting is not yet finalized
        if ($meeting->status !== 'finalized') {
            $existingIds = $meeting->attendances->pluck('borrower_id')->toArray();
            $missingMembers = Borrower::where('borrower_status', 'active')
                ->whereNotIn('id', $existingIds)
                ->get();

            foreach ($missingMembers as $member) {
                MeetingAttendance::create([
                    'meeting_id'  => $meeting->id,
                    'borrower_id' => $member->id,
                    'status'      => 'present',
                    'fine_amount' => 0,
                    'fine_paid'   => 0,
                    'fine_status' => 'none',
                ]);
            }

            if ($missingMembers->isNotEmpty()) {
                $meeting->load('attendances.borrower');
            }
        }

        $activeMembers = Borrower::where('borrower_status', 'active')->orderBy('firstname')->get();
        $activeRule    = RuleService::forPeriod($meeting->meeting_date->format('Y-m')) ?? RuleService::current();
        $currency      = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $presentCount = $meeting->attendances->whereIn('status', ['present', 'late'])->count();
        $quorumReached = $presentCount >= (int) $meeting->quorum_required;

        $expensesVaultBalance = round(
            DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'),
            2
        );

        return view('governance.show', compact(
            'meeting',
            'activeMembers',
            'activeRule',
            'currency',
            'presentCount',
            'quorumReached',
            'expensesVaultBalance'
        ));
    }

    /**
     * Show edit form for a Sitting.
     */
    public function edit(Meeting $meeting)
    {
        $activeMembers = Borrower::where('borrower_status', 'active')->orderBy('firstname')->get();
        return view('governance.edit', compact('meeting', 'activeMembers'));
    }

    /**
     * Update Sitting metadata.
     */
    public function update(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'sitting_number'  => 'required|string|max:50',
            'title'           => 'required|string|max:255',
            'meeting_type'    => 'required|string|in:regular,agm,sgm,committee,emergency',
            'meeting_date'    => 'required|date',
            'start_time'      => 'nullable',
            'end_time'        => 'nullable',
            'location_type'   => 'required|string|in:physical,virtual,hybrid',
            'venue_or_link'   => 'nullable|string|max:255',
            'quorum_required' => 'required|integer|min:1',
            'status'          => 'required|string|in:scheduled,in_progress,finalized,cancelled',
            'chairperson_id'  => 'nullable|exists:borrowers,id',
            'secretary_id'    => 'nullable|exists:borrowers,id',
            'agenda'          => 'nullable|string',
        ]);

        $before = $meeting->only(array_keys($data));
        $meeting->update($data);

        AuditTrailService::log(
            'system',
            'meeting_updated',
            "Updated sitting details for [{$meeting->sitting_number}] - {$meeting->title}.",
            $meeting,
            $before,
            $data
        );

        return redirect()->route('governance.show', $meeting)
            ->with('success', 'Sitting details updated successfully.');
    }

    /**
     * Delete a draft/scheduled sitting (blocked if finalized or fines already paid).
     */
    public function destroy(Meeting $meeting)
    {
        if ($meeting->status === 'finalized') {
            return back()->with('error', 'Finalized sittings cannot be deleted for governance audit compliance.');
        }

        $hasPaidFines = $meeting->attendances()->where('fine_paid', '>', 0)->exists();
        if ($hasPaidFines) {
            return back()->with('error', 'Cannot delete a sitting that already has settled attendance fines.');
        }

        $label = "{$meeting->sitting_number} ({$meeting->title})";
        $meeting->delete();

        AuditTrailService::log(
            'system',
            'meeting_deleted',
            "Deleted unfinalized sitting [{$label}].",
            null
        );

        return redirect()->route('governance.index')
            ->with('success', "Sitting [{$label}] removed.");
    }

    /**
     * Save Roll Call Attendance & Calculate Policy Fines (recorded as unpaid obligations until finalized/paid).
     */
    public function saveAttendance(Request $request, Meeting $meeting)
    {
        $request->validate([
            'attendance'                  => 'required|array',
            'attendance.*.status'         => 'required|in:present,late,excused,absent',
            'attendance.*.arrival_time'   => 'nullable',
            'attendance.*.apology_reason' => 'nullable|string|max:255',
        ]);

        //$rule = RuleService::forPeriod($meeting->meeting_date->format('Y-m')) ?? RuleService::current();
        //$latenessFine = (float) ($rule->meeting_lateness_fine ?? 100);
        //$absenceFine  = (float) ($rule->meeting_absence_fine ?? 250);

        $periodRule   = RuleService::forPeriod($meeting->meeting_date->format('Y-m'));
        $currentRule  = RuleService::current();
        $latenessFine = (float) (($periodRule?->meeting_lateness_fine > 0 ? $periodRule->meeting_lateness_fine : null) ?? $currentRule?->meeting_lateness_fine ?? 100);
        $absenceFine  = (float) (($periodRule?->meeting_absence_fine > 0 ? $periodRule->meeting_absence_fine : null) ?? $currentRule?->meeting_absence_fine ?? 250);


        DB::transaction(function () use ($request, $meeting, $latenessFine, $absenceFine) {
            $presentCount = 0;

            foreach ($request->attendance as $attendanceId => $row) {
                $att = MeetingAttendance::where('meeting_id', $meeting->id)->find($attendanceId);
                if (!$att) {
                    continue;
                }

                $status = $row['status'];
                if (in_array($status, ['present', 'late'], true)) {
                    $presentCount++;
                }

                // Do not overwrite already paid/waived fines unless status changed to present/excused
                $fineAmount = 0.00;
                if ($status === 'late') {
                    $fineAmount = $latenessFine;
                } elseif ($status === 'absent') {
                    $fineAmount = $absenceFine;
                }

                $fineStatus = $att->fine_status;
                if ($att->fine_paid <= 0 && $att->fine_status !== 'waived') {
                    $fineStatus = $fineAmount > 0 ? 'unpaid' : 'none';
                }

                $att->update([
                    'status'         => $status,
                    'arrival_time'   => $row['arrival_time'] ?? null,
                    'apology_reason' => $row['apology_reason'] ?? null,
                    'fine_amount'    => $att->fine_paid > 0 ? $att->fine_amount : $fineAmount,
                    'fine_status'    => $fineStatus,
                ]);
            }

            $meeting->update([
                'quorum_met' => $presentCount >= (int) $meeting->quorum_required,
                'status'     => $meeting->status === 'scheduled' ? 'in_progress' : $meeting->status,
            ]);
        });

        return back()->with('success', 'Roll call attendance saved and policy fine obligations updated.');
    }

    /**
     * Save Structured Minutes & Matters Arising.
     */
    public function saveMinutes(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'matters_arising' => 'nullable|string',
            'minutes_body'    => 'nullable|string',
        ]);

        $meeting->update([
            ...$data,
            'status' => $meeting->status === 'scheduled' ? 'in_progress' : $meeting->status,
        ]);

        AuditTrailService::log(
            'system',
            'meeting_minutes_updated',
            "Updated minutes record for sitting [{$meeting->sitting_number}].",
            $meeting
        );

        return back()->with('success', 'Sitting minutes saved successfully.');
    }

    /**
     * Add a formal Resolution / Motion to the Sitting.
     */
    public function storeResolution(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'title'         => 'required|string|max:255',
            'category'      => 'required|string|in:policy,financial,loan_ratification,investment,welfare,other',
            'description'   => 'nullable|string',
            'votes_for'     => 'required|integer|min:0',
            'votes_against' => 'required|integer|min:0',
            'votes_abstain' => 'required|integer|min:0',
            'outcome'       => 'required|string|in:proposed,passed,rejected,deferred',
            'proposed_by'   => 'nullable|exists:borrowers,id',
            'seconded_by'   => 'nullable|exists:borrowers,id',
        ]);

        $seq = $meeting->resolutions()->count() + 1;
        $code = 'RES-' . $meeting->id . '-' . str_pad($seq, 2, '0', STR_PAD_LEFT);

        $resolution = $meeting->resolutions()->create([
            ...$data,
            'resolution_code' => $code,
        ]);

        AuditTrailService::log(
            'system',
            'resolution_recorded',
            "Recorded resolution [{$code}] ({$resolution->title}) with outcome [" . strtoupper($resolution->outcome) . "].",
            $resolution
        );

        return back()->with('success', "Resolution [{$code}] logged.");
    }

    public function updateResolutionOutcome(Request $request, MeetingResolution $resolution)
    {
        $request->validate([
            'outcome' => 'required|in:proposed,passed,rejected,deferred',
        ]);

        $resolution->update(['outcome' => $request->outcome]);
        return back()->with('success', "Resolution [{$resolution->resolution_code}] marked as " . strtoupper($request->outcome) . ".");
    }

    public function destroyResolution(MeetingResolution $resolution)
    {
        $resolution->delete();
        return back()->with('success', 'Resolution removed.');
    }

    /**
     * Add an Action Item assigned to an official/member.
     */
    public function storeActionItem(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'task_title'              => 'required|string|max:255',
            'assigned_to_borrower_id' => 'nullable|exists:borrowers,id',
            'due_date'                => 'nullable|date',
            'priority'                => 'required|in:low,normal,high,urgent',
            'notes'                   => 'nullable|string',
        ]);

        $meeting->actionItems()->create([
            ...$data,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Action item assigned.');
    }

    public function toggleActionItem(MeetingActionItem $actionItem)
    {
        $isDone = $actionItem->status === 'completed';
        $actionItem->update([
            'status'       => $isDone ? 'pending' : 'completed',
            'completed_at' => $isDone ? null : now(),
        ]);

        return back()->with('success', 'Action item status updated.');
    }

    public function destroyActionItem(MeetingActionItem $actionItem)
    {
        $actionItem->delete();
        return back()->with('success', 'Action item deleted.');
    }

    /**
     * Finalize Sitting: Lock minutes, confirm unpaid fine obligations, and optionally
     * deduct sitting facilitation/refreshments expense from the Expenses Sub-Vault.
     */
    public function finalizeSitting(Request $request, Meeting $meeting)
    {
        $request->validate([
            'log_sitting_expense'   => 'nullable|boolean',
            'expense_amount'        => 'nullable|numeric|min:1',
            'expense_category'      => 'nullable|in:refreshments,transport,stationery,other',
            'expense_payment_method'=> 'nullable|in:cash,mpesa,bank_wire',
            'expense_reference'     => 'nullable|string|max:100',
            'expense_description'   => 'nullable|string|max:500',
        ]);

        $logExpense = $request->boolean('log_sitting_expense');
        $expenseAmount = (float) ($request->expense_amount ?? 0);

        if ($logExpense && $expenseAmount > 0) {
            $expensesVaultBalance = round(
                DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'),
                2
            );

            if ($expenseAmount > $expensesVaultBalance) {
                return back()->with('error', 'Insufficient Expenses Sub-Vault balance (Available: KES ' . number_format($expensesVaultBalance, 2) . ') to post sitting expense.');
            }
        }

        DB::transaction(function () use ($request, $meeting, $logExpense, $expenseAmount) {
            $presentCount = $meeting->attendances()->whereIn('status', ['present', 'late'])->count();

            $meeting->update([
                'status'       => 'finalized',
                'quorum_met'   => $presentCount >= (int) $meeting->quorum_required,
                'finalized_at' => now(),
            ]);

            if ($logExpense && $expenseAmount > 0) {
                $expense = Expense::create([
                    'expense_date'        => $meeting->meeting_date->toDateString(),
                    'category'            => $request->expense_category ?? 'refreshments',
                    'amount'              => $expenseAmount,
                    'payment_method'      => $request->expense_payment_method ?? 'cash',
                    'reference_number'    => strtoupper($request->expense_reference ?? ('SIT-EXP-' . $meeting->id)),
                    'description'         => $request->expense_description ?: "Sitting [{$meeting->sitting_number}] facilitation & refreshments expense.",
                    'recorded_by_user_id' => Auth::id() ?? 1,
                ]);

                $currentBal = round(
                    DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'),
                    2
                );

                DB::table('expenses_vault_ledgers')->insert([
                    'type'             => 'expense_payout',
                    'transaction_code' => $expense->reference_number,
                    'description'      => "GOVERNANCE OUTFLOW: Sitting [{$meeting->sitting_number}] expense voucher #{$expense->id}.",
                    'debit'            => $expenseAmount,
                    'credit'           => 0,
                    'balance'          => round($currentBal - $expenseAmount, 2),
                    'user_id'          => Auth::id() ?? 1,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            AuditTrailService::log(
                'system',
                'sitting_finalized',
                "Finalized sitting [{$meeting->sitting_number}] ({$meeting->title}). Quorum: " . ($meeting->quorum_met ? 'MET' : 'NOT MET') . ".",
                $meeting
            );
        });

        return back()->with('success', "Sitting [{$meeting->sitting_number}] finalized and locked.");
    }

    /**
     * Governance Fines Ledger (/governance/fines-ledger)
     */
    public function finesLedger(Request $request)
    {
        $status = $request->input('fine_status', 'unpaid');
        $search = $request->input('search');

        $query = MeetingAttendance::with(['meeting', 'borrower', 'contribution'])
            ->where('fine_amount', '>', 0);

        if ($status && $status !== 'ALL') {
            if ($status === 'unpaid') {
                $query->whereIn('fine_status', ['unpaid', 'partial']);
            } else {
                $query->where('fine_status', $status);
            }
        }

        if ($search) {
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%");
            });
        }

        $fines = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        //$totalAssessed = MeetingAttendance::sum('fine_amount');
        //$totalCollected = MeetingAttendance::sum('fine_paid');
        //$totalOutstanding = round($totalAssessed - $totalCollected, 2);
                $totalAssessed    = MeetingAttendance::sum('fine_amount');
        $totalCollected   = MeetingAttendance::sum('fine_paid');
        $totalOutstanding = round(
            MeetingAttendance::whereIn('fine_status', ['unpaid', 'partial'])
                ->selectRaw('COALESCE(SUM(fine_amount - fine_paid), 0) as due')
                ->value('due') ?? 0,
            2
        );

        return view('governance.fines', compact(
            'fines',
            'currency',
            'totalAssessed',
            'totalCollected',
            'totalOutstanding'
        ));
    }

    /**
     * Settle an unpaid attendance fine -> Posts official Penalty Contribution Receipt & Credits Central Vault.
     */
    public function settleFine(Request $request, MeetingAttendance $attendance, SettingService $settings)
    {
        $outstanding = $attendance->unpaid_balance;
        if ($outstanding <= 0) {
            return back()->with('error', 'This attendance fine has no remaining balance.');
        }

        $data = $request->validate([
            'amount'           => 'required|numeric|min:1|max:' . $outstanding,
            'payment_date'     => 'required|date|before_or_equal:today',
            'transaction_code' => 'nullable|string|max:100',
        ]);

        $attendance->load(['borrower', 'meeting']);
        $borrower = $attendance->borrower;
        $meeting  = $attendance->meeting;

        DB::transaction(function () use ($attendance, $borrower, $meeting, $data, $settings) {
            $paidSlice = round((float) $data['amount'], 2);
            $period    = \Carbon\Carbon::parse($data['payment_date'])->format('Y-m');
            $rule      = RuleService::forPeriod($period) ?? RuleService::current();
            $receiptNo = $settings->generateReceiptNumber();
            $txCode    = !empty($data['transaction_code']) ? strtoupper(trim($data['transaction_code'])) : null;

            $contribution = Contribution::create([
                'borrower_id'       => $borrower->id,
                'chama_id'          => $borrower->chama_id,
                'rule_id'           => $rule?->id,
                'amount'            => $paidSlice,
                'shares_amount'     => 0.00,
                'insurance_amount'  => 0.00,
                'contribution_date' => $data['payment_date'],
                'period'            => $period,
                'type'              => 'penalty',
                'status'            => 'paid',
                'receipt_no'        => $receiptNo,
                'transaction_code'  => $txCode,
                'notes'             => "Governance " . strtoupper($attendance->status) . " fine settlement for Sitting [{$meeting->sitting_number}].",
            ]);

            $lastVault = (float) (DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0);
            DB::table('central_vault_ledgers')->insert([
                'chama_id'         => $borrower->chama_id,
                'type'             => 'contribution_penalty',
                'transaction_code' => $txCode ?? $receiptNo,
                'description'      => "GOVERNANCE FINE COLLECTION: Settled {$attendance->status} fine from [{$borrower->full_name}] for Sitting [{$meeting->sitting_number}]. Receipt #{$receiptNo}",
                'debit'            => 0,
                'credit'           => $paidSlice,
                'balance'          => round($lastVault + $paidSlice, 2),
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            $newPaidTotal = round((float) $attendance->fine_paid + $paidSlice, 2);
            $newStatus    = $newPaidTotal >= (float) $attendance->fine_amount ? 'paid' : 'partial';

            $attendance->update([
                'fine_paid'       => $newPaidTotal,
                'fine_status'     => $newStatus,
                'contribution_id' => $contribution->id,
            ]);
        });

        return back()->with('success', 'Attendance fine settled, receipt issued, and Central Vault credited.');
    }

    /**
     * Waive an unpaid attendance fine with audit logging.
     */
    public function waiveFine(Request $request, MeetingAttendance $attendance)
    {
        $request->validate([
            'waiver_reason' => 'required|string|min:4|max:255',
        ]);

        $attendance->load(['borrower', 'meeting']);

        $attendance->update([
            'fine_status'    => 'waived',
            'apology_reason' => trim(($attendance->apology_reason ? $attendance->apology_reason . ' | ' : '') . 'WAIVED: ' . $request->waiver_reason),
        ]);

        AuditTrailService::log(
            'financial',
            'governance_fine_waived',
            "Waived KES " . number_format($attendance->unpaid_balance, 2) . " attendance fine for [{$attendance->borrower->full_name}] on Sitting [{$attendance->meeting->sitting_number}]. Reason: {$request->waiver_reason}",
            $attendance
        );

        return back()->with('success', 'Attendance fine waived and logged to audit trail.');
    }

        /**
     * Global Action Items & Committee Tasks Tracker (/governance/action-items)
     */
    public function actionItemsLedger(Request $request)
    {
        $status   = $request->input('status', 'open');
        $priority = $request->input('priority');
        $search   = $request->input('search');

        $query = MeetingActionItem::with(['meeting', 'assignee']);

        if ($status && $status !== 'ALL') {
            if ($status === 'open') {
                $query->where('status', '!=', 'completed');
            } else {
                $query->where('status', $status);
            }
        }

        if ($priority && $priority !== 'ALL') {
            $query->where('priority', $priority);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('task_title', 'like', "%{$search}%")
                  ->orWhereHas('assignee', fn($aq) => $aq->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"));
            });
        }

        $items = $query->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalTasks     = MeetingActionItem::count();
        $openTasks      = MeetingActionItem::where('status', '!=', 'completed')->count();
        $completedTasks = MeetingActionItem::where('status', 'completed')->count();
        $overdueTasks   = MeetingActionItem::where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        return view('governance.action_items', compact(
            'items',
            'totalTasks',
            'openTasks',
            'completedTasks',
            'overdueTasks'
        ));
    }


    /**
     * Export Signed-Ready Official Minutes PDF via DomPDF.
     */
    public function exportMinutesPdf(Meeting $meeting)
    {
        $meeting->load([
            'attendances.borrower',
            'resolutions.proposer',
            'resolutions.seconder',
            'actionItems.assignee',
            'chairperson',
            'secretary',
        ]);

        //$brandingTitle = Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GOVERNANCE & MINUTES RECORD';
        $rawTitle      = Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA YETU';
        $chamaName     = trim(explode('-', $rawTitle)[0]) ?: 'CHAMA YETU';
        $brandingTitle = strtoupper($chamaName) . ' — SECRETARIAT & GOVERNANCE RECORD';
        $currency      = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        //$currency      = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $pdf = Pdf::loadView('governance.exports.minutes_pdf', compact(
            'meeting',
            'brandingTitle',
            'currency'
        ))->setPaper('a4', 'portrait');

        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', $meeting->sitting_number ?? ('Sitting_' . $meeting->id));
        return $pdf->download("Minutes_{$safeCode}_" . $meeting->meeting_date->format('Y-m-d') . '.pdf');
    }
}
