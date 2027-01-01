<?php

namespace App\Http\Controllers;

use App\Models\SystemRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SystemRuleController extends Controller
{
    /**
     * Display a listing of your chronological policies.
     */
    public function index()
    {
        // Sort chronologically by the newest effective date first
        $rules = SystemRule::orderByDesc('effective_from')->paginate(20);

        return view('rules.index', compact('rules'));
    }

    /**
     * Show the form for creating a new policy version set.
     */
    public function create()
    {
        return view('rules.create');
    }


    /**
     * Show the form for editing an existing policy parameters row.
     */
    public function edit(SystemRule $rule)
    {
        return view('rules.edit', compact('rule'));
    }


    /*
     * Store a newly created policy set and log a financial audit entry.
     *
    public function store(Request $request)
    {
        $data = $request->validate([
            'effective_from'       => 'required|date',
            'monthly_contribution' => 'required|numeric|min:1',
            'shares_allocation'    => 'required|numeric|min:0',
            'insurance_allocation' => 'required|numeric|min:0',
            'penalty_amount'       => 'required|numeric|min:0',
            'grace_days'           => 'required|integer|min:0',
            'interest_rate'        => 'required|numeric|min:0',
            'loan_multiplier'      => 'required|integer|min:1',
            'max_repayment_months' => 'required|integer|min:1',
            'notes'                => 'nullable|string',
        ]);

        $data['active'] = true;

        // Create the new system rule entry
        $rule = SystemRule::create($data);

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Record the new policy creation details
        \App\Models\AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'rule_created',
            'entity_type' => 'App\Models\SystemRule',
            'entity_id'   => $rule->id,
            'description' => "Created a brand-new Chama financial policy version set effective from [{$rule->effective_from}]. Contribution set to KES " . number_format($rule->monthly_contribution, 2) . " | Loan Multiplier: x{$rule->loan_multiplier}.",
            'ip_address'  => $request->ip(),
        ]);

        return redirect()
            ->route('rules.index')
            ->with('success', 'Policy version set created and audited successfully.');
    }


    /**
     * Update an existing policy row set and log an uneditable audit entry.
     *
    public function update(Request $request, SystemRule $rule)
    {
        $data = $request->validate([
            'effective_from'       => 'required|date',
            'monthly_contribution' => 'required|numeric|min:1',
            'shares_allocation'    => 'required|numeric|min:0',
            'insurance_allocation' => 'required|numeric|min:0',
            'penalty_amount'       => 'required|numeric|min:0',
            'grace_days'           => 'required|integer|min:0',
            'interest_rate'        => 'required|numeric|min:0',
            'loan_multiplier'      => 'required|integer|min:1',
            'max_repayment_months' => 'required|integer|min:1',
            'notes'                => 'nullable|string',
            'active'               => 'nullable|boolean',
        ]);

        // Update the database records row
        $rule->update($data);

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Record the policy adjustment details
        \App\Models\AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'rule_updated',
            'entity_type' => 'App\Models\SystemRule',
            'entity_id'   => $rule->id,
            'description' => "Modified existing financial policy parameters row #{$rule->id} (Effective: {$rule->effective_from}). Contribution: KES " . number_format($rule->monthly_contribution, 2) . " | Loan Multiplier: x{$rule->loan_multiplier}.",
            'ip_address'  => $request->ip(),
        ]);

        return back()->with('success', 'Policy configuration details updated and audited successfully.');
    }*/

    
        /**
     * Store a newly created policy set and log a financial audit entry with state profiles.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            //'effective_from'       => 'required|date',
            'effective_from'       => 'required|date|before_or_equal:today',
            'monthly_contribution' => 'required|numeric|min:1',
            'registration_fee'     => 'required|numeric|min:0',
            'shares_allocation'    => 'required|numeric|min:0',
            'insurance_allocation' => 'required|numeric|min:0',
            'penalty_amount'       => 'required|numeric|min:0',
            'overdue_penalty_rate' => 'required|numeric|min:0|max:100',
            'grace_days'           => 'required|integer|min:0',
            'interest_rate'        => 'required|numeric|min:0',
            'loan_multiplier'      => 'required|integer|min:1',
            'max_repayment_months' => 'required|integer|min:1',
            'exit_refund_percentage' => 'required|numeric|min:0|max:100',
            'notes'                => 'nullable|string',

            'meeting_lateness_fine'     => 'nullable|numeric|min:0',
            'meeting_absence_fine'      => 'nullable|numeric|min:0',
            'quorum_percentage'         => 'nullable|integer|min:1|max:100',

        ]);

        $totalSplit = round((float) $data['shares_allocation'] + (float) $data['insurance_allocation'], 2);
        $grossCap   = round((float) $data['monthly_contribution'], 2);

        if (abs($totalSplit - $grossCap) > 0.001) {
            return back()
                ->withInput()
                ->withErrors([
                    'insurance_allocation' => "Allocation mismatch: Shares (" . number_format($data['shares_allocation'], 2) . ") + Insurance (" . number_format($data['insurance_allocation'], 2) . ") must equal the Gross Monthly Contribution Cap (" . number_format($grossCap, 2) . ").",
                ]);
        }

        //$data['active'] = true;

        //$rule = SystemRule::create($data);

        $data['active'] = $request->boolean('active', true);

        $rule = SystemRule::create($data);

        if ($rule->active) {
            SystemRule::where('id', '!=', $rule->id)->update(['active' => false]);
        }

        /* 🚀 FIXED: Logs the initial array parameters baseline
        \App\Models\AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'rule_created',
            'entity_type' => 'App\Models\SystemRule',
            'entity_id'   => $rule->id,
            'description' => "Deployed a brand-new Chama financial policy version set effective from [{$rule->effective_from}]. Monthly Contribution: KES " . number_format($rule->monthly_contribution, 2) . " | Loan Multiplier: x{$rule->loan_multiplier}.",
            'old_values'  => null,
            'new_values'  => $data, // 🚀 SYSTEM PROFILE LOGGED
            'ip_address'  => $request->ip(),
        ]);*/

        return redirect()
            ->route('rules.index')
            ->with('success', 'Policy version set created and audited successfully.');
    }

    /**
     * Update an existing policy row set and log an uneditable audit entry with full diff tracking.
     */
    public function update(Request $request, SystemRule $rule)
    {
        $data = $request->validate([
            //'effective_from'       => 'required|date',
            'effective_from'       => 'required|date|before_or_equal:today',
            'monthly_contribution' => 'required|numeric|min:1',
            'registration_fee'     => 'required|numeric|min:0',
            'shares_allocation'    => 'required|numeric|min:0',
            'insurance_allocation' => 'required|numeric|min:0',
            'penalty_amount'       => 'required|numeric|min:0',
            'overdue_penalty_rate' => 'required|numeric|min:0|max:100',
            'grace_days'           => 'required|integer|min:0',
            'interest_rate'        => 'required|numeric|min:0',
            'loan_multiplier'      => 'required|integer|min:1',
            'max_repayment_months' => 'required|integer|min:1',
            'exit_refund_percentage' => 'required|numeric|min:0|max:100',
            'notes'                => 'nullable|string',
            'active'               => 'nullable|boolean',

            'meeting_lateness_fine'     => 'nullable|numeric|min:0',
            'meeting_absence_fine'      => 'nullable|numeric|min:0',
            'quorum_percentage' => 'nullable|integer|min:1|max:100',

        ]);

        $totalSplit = round((float) $data['shares_allocation'] + (float) $data['insurance_allocation'], 2);
        $grossCap   = round((float) $data['monthly_contribution'], 2);

        if (abs($totalSplit - $grossCap) > 0.001) {
            return back()
                ->withInput()
                ->withErrors([
                    'insurance_allocation' => "Allocation mismatch: Shares (" . number_format($data['shares_allocation'], 2) . ") + Insurance (" . number_format($data['insurance_allocation'], 2) . ") must equal the Gross Monthly Contribution Cap (" . number_format($grossCap, 2) . ").",
                ]);
        }

        // Capture the original state values before committing changes
        //$oldStateProfile = $rule->only(array_keys($data));

        //$rule->update($data);
                
        $data['active'] = $request->boolean('active');

        $oldStateProfile = $rule->only(array_keys($data));

        $rule->update($data);

        if ($rule->active) {
            SystemRule::where('id', '!=', $rule->id)->update(['active' => false]);
        }

        /* 🚀 FIXED: Captures exact array diff comparisons for absolute visibility
        \App\Models\AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'rule_updated',
            'entity_type' => 'App\Models\SystemRule',
            'entity_id'   => $rule->id,
            'description' => "Modified existing financial policy parameters row #{$rule->id} (Effective: {$rule->effective_from}). Contribution: KES " . number_format($rule->monthly_contribution, 2) . " | Loan Multiplier: x{$rule->loan_multiplier}.",
            'old_values'  => $oldStateProfile, // 🚀 EXACT OLD VALUES LOGGED
            'new_values'  => $data,            // 🚀 EXACT NEW VALUES LOGGED
            'ip_address'  => $request->ip(),
        ]);*/

        return back()->with('success', 'Policy configuration details updated and audited successfully.');
    }
    

    /**
     * Display a full creative dossier view of a specific Financial Policy & System Rule set.
     */
    public function show($id)
    {
        $rule = \App\Models\SystemRule::findOrFail($id);

        // Fetch any audit logs tied to this policy record
        $policyLogs = \DB::table('central_audit_logs')
            ->where('auditable_type', 'App\Models\SystemRule')
            ->where('auditable_id', $rule->id)
            ->orderBy('id', 'desc')
            ->get();

        // Determine effective end date based on the next chronological policy milestone
        $nextPolicy = \App\Models\SystemRule::where('effective_from', '>', $rule->effective_from)
            ->orderBy('effective_from', 'asc')
            ->first();

        $effectiveUntil = $nextPolicy
            ? \Carbon\Carbon::parse($nextPolicy->effective_from)->subDay()->format('d M Y')
            : 'Present (Ongoing)';

        return view('settings.rules.show', compact('rule', 'policyLogs', 'effectiveUntil'));
    }


}
