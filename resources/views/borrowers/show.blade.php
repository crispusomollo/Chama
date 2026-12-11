@extends('layouts.erp')

@section('title', 'Member Profile - ' . $borrower->full_name)

@section('content')

<div class="space-y-6">

    <!-- 🏛️ GLOBAL TOP ERP STICKY BANNER BAR -->
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fadeIn">
        <div>
            <h2 class="text-xl font-bold text-gray-800">{{ $borrower->firstname }} {{ $borrower->lastname }}</h2>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1 text-xs text-gray-500 font-medium">
                <div><span class="text-gray-400">📅 Date Joined:</span> {{ $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date)->format('d M Y') : 'N/A' }}</div>
                <div class="text-gray-300">|</div>
                <div><span class="text-gray-400">📞 Phone:</span> <span class="text-gray-800 font-mono font-bold">{{ $borrower->contact_no ?? 'N/A' }}</span></div>
                <div class="text-gray-300">|</div>
                <div><span class="text-gray-400">✉️ Email:</span> <span class="text-gray-800 font-semibold">{{ $borrower->email ?? 'N/A' }}</span></div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <!-- Dynamic Risk Rating Badge -->
            <div class="flex items-center gap-1.5 text-xs font-bold">
                <span class="text-gray-400 font-medium">📊 Credit Health:</span>
                @if($creditScore >= 75)
                    <span class="text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200 uppercase tracking-wide font-black text-[11px] shadow-3xs">{{ $creditScore }}/100 (Low Risk)</span>
                @elseif($creditScore >= 50)
                    <span class="text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200 uppercase tracking-wide font-black text-[11px] shadow-3xs">{{ $creditScore }}/100 (Med Risk)</span>
                @else
                    <span class="text-red-700 bg-red-50 px-2.5 py-1 rounded-lg border border-red-200 uppercase tracking-wide font-black text-[11px] shadow-3xs animate-pulse">{{ $creditScore }}/100 (High Risk)</span>
                @endif
            </div>
            <a href="{{ route('member.statements.index', ['borrower_id' => $borrower->id]) }}"
   class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-3xs transition">
    📄 Full Member Statement
</a>

            <a href="{{ route('borrowers.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs">
                ← Back To Directory
            </a>
        </div>
    </div>

    <!-- 📊 UPGRADED COMPREHENSIVE 6-COLUMN FINANCIAL KPI GRID MATRIX ROW -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-green-500">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Total Contributions</p>
            <h2 class="text-base font-black text-green-600 mt-1">KES {{ number_format($totalContributions, 2) }}</h2>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-indigo-500">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Total Loans Allocated</p>
            <h2 class="text-base font-black text-indigo-600 mt-1">KES {{ number_format($totalLoans, 2) }}</h2>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-red-500">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Outstanding Liability</p>
            <h2 class="text-base font-black text-red-600 mt-1">KES {{ number_format($totalOutstanding, 2) }}</h2>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Active Run Loans</p>
            <h2 class="text-base font-black text-blue-600 mt-0.5">{{ $activeLoans }} Accounts</h2>
            <div class="text-[9px] text-gray-400 font-medium mt-1">Settled Completed: <span class="font-bold text-gray-600">{{ $completedLoans }}</span></div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Overdue Arrears</p>
            <h2 class="text-base font-black {{ $overdueLoans > 0 ? 'text-red-600' : 'text-slate-700' }} mt-0.5">{{ $overdueLoans }} Defaults</h2>
            <div class="text-[9px] font-bold mt-1 {{ $overdueLoans > 0 ? 'text-red-500' : 'text-emerald-500' }}">{{ $overdueLoans > 0 ? '⚠️ Penalties Active' : '✓ Account Clean' }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-amber-500">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Welfare Claims Approved</p>
            @php $memberWelfareSpent = \App\Models\WelfareClaim::where('member_id', $borrower->id)->where('status', 'approved')->sum('amount_approved'); @endphp
            <h2 class="text-base font-black text-amber-600 mt-1">KES {{ number_format($memberWelfareSpent, 2) }}</h2>
        </div>
    </div>

    <!-- 🗂️ TIMELINE MODULE 1: RECENT CONTRIBUTIONS RECEIPTS LOG -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden mt-6">
        
        <div class="p-4 bg-gray-50/80 border-b">
            <h3 class="font-bold text-gray-800 text-xs uppercase tracking-wider">Recent Capital Deposits Ledger</h3>
            <p class="text-[10px] text-gray-400 mt-0.5 leading-normal font-medium">Displaying your most recent 5 transaction receipts only. Full history is archived inside the master books.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Posting Date</th>
                        <th class="px-4 py-3 text-left">Receipt Number</th>
                        <th class="px-4 py-3 text-left">Ref Code</th>
                        <th class="px-4 py-3 text-left">Category Allocation Type</th>
                        <th class="px-4 py-3 text-right">Gross Cash Credited</th>
                        <th class="px-4 py-3 text-center">Action Voucher</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($contributions as $c)
                        <tr class="hover:bg-gray-50/50 transition font-medium text-gray-700">
                            <td class="px-4 py-3.5 font-mono text-gray-500">{{ \Carbon\Carbon::parse($c->contribution_date)->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 font-bold font-mono text-blue-600">#{{ $c->receipt_no ?? 'VCH-'.str_pad($c->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-3.5 font-mono text-slate-800 font-bold uppercase">{{ $c->transaction_code ?? 'N/A' }}</td>
                            <td class="px-4 py-3.5 uppercase"><span class="bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded font-bold text-[9px] border">{{ $c->type }}</span></td>
                            <td class="px-4 py-3.5 text-right font-black text-green-600 font-mono">KES {{ number_format($c->amount, 2) }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <a href="{{ route('contributions.receipt', $c->id) }}" target="_blank" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold px-3 py-1 rounded border border-emerald-200 text-[10px] transition shadow-3xs">🖨️ View Receipt</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400 italic">No savings deposit receipts logged for this member.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 🗂️ TIMELINE MODULE 2: LOAN PORTFOLIO HISTORY -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-gray-50/80 border-b">
            <h3 class="font-bold text-gray-800 text-xs uppercase tracking-wider">Historical Credit Accounts Matrix</h3>
            <p class="text-[10px] text-gray-400 mt-0.5 leading-normal font-medium">Displaying your most recent 5 loans. 
                Full history is archived inside the master books.</p>
        
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Loan Principal</th>
                        <th class="px-4 py-3 text-left">Interest Size</th>
                        <th class="px-4 py-3 text-right">Outstanding Debt</th>
                        <th class="px-4 py-3 text-center">Lifecycle Status</th>
                        <th class="px-4 py-3 text-left">Due Date Deadline</th>
                        <th class="px-4 py-3 text-center">Actions Link</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($loans as $loan)
                        <tr class="hover:bg-gray-50/50 transition font-medium text-gray-700">
                            <td class="px-4 py-3.5 font-bold text-gray-900">KES {{ number_format($loan->amount, 2) }}</td>
                            <td class="px-4 py-3.5 font-mono">KES {{ number_format($loan->interest_amount, 2) }}</td>
                            <td class="px-4 py-3.5 text-right font-black text-red-600 font-mono">KES {{ number_format($loan->balance, 2) }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2 py-0.5 rounded font-black text-[9px] uppercase border
                                    {{ $loan->loan_status === 'completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : '' }}
                                    {{ $loan->loan_status === 'overdue' ? 'bg-red-50 text-red-700 border-red-200 animate-pulse' : '' }}
                                    {{ $loan->loan_status === 'active' || $loan->loan_status === 'ongoing' ? 'bg-blue-50 text-blue-700 border-blue-200' : '' }}
                                ">{{ str_replace('_', ' ', $loan->loan_status ?? $loan->application_status) }}</span>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-gray-500">{{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <a href="{{ route('repayments.show', $loan->id) }}" class="bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold px-2 py-1 rounded border border-blue-200 text-[10px] shadow-3xs transition">📊 Statement</a>
                                    <a href="{{ route('loans.schedule_view', $loan->id) }}" class="bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold px-2 py-1 rounded border text-[10px] shadow-3xs transition">🕒 Timeline</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400 italic">No credit loan accounts linked to this member profile.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>


        <!-- 🗂️ REGISTRY CARD 2: RECENT LOAN REPAYMENTS LEDGER (LAST 5 VOUCHERS) -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden mt-6">
        <div class="p-4 bg-gray-50 border-b">
            <h4 class="font-black text-slate-800 text-xs uppercase tracking-wider">Recent Loan Repayment Clearance Slips</h4>
            <p class="text-[10px] text-gray-400 mt-0.5">Displaying the most recent 5 transaction vouchers committed to credit amortization accounts.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-gray-100/80 text-gray-500 font-bold border-b text-[10px] uppercase">
                    <tr>
                        <th class="p-3">Payment Date</th>
                        <th class="p-3">Receipt Number</th>
                        <th class="p-3">Payment Method</th>
                        <th class="p-3 text-right">Cash Recovered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-600 font-semibold font-mono">
                    @forelse($recentRepayments as $pay)
                        <tr class="hover:bg-slate-50/50">
                            <td class="p-3 font-sans text-gray-500">{{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}</td>
                            <td class="p-3 text-blue-600 font-bold">#{{ $pay->receipt_number ?? 'REC-'.$pay->id }}</td>
                            <td class="p-3 uppercase text-gray-700 font-sans">{{ $pay->payment_method }}</td>
                            <td class="p-3 text-right text-emerald-600 font-black">KES {{ number_format($pay->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-6 text-center text-gray-400 italic font-sans font-medium">No credit amortization repayment transactions recorded against this profile.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 🗂️ REGISTRY CARD 3: WELFARE CLAIMS TRACKING LOG (LAST 5 ENTRIES) -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden mt-6">
        <div class="p-4 bg-gray-50 border-b">
            <h4 class="font-black text-slate-800 text-xs uppercase tracking-wider">Welfare & Social Protection Claims Logs</h4>
            <p class="text-[10px] text-gray-400 mt-0.5">Displaying your historical social emergency pool payouts disbursements files records.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-gray-100/80 text-gray-500 font-bold border-b text-[10px] uppercase">
                    <tr>
                        <th class="p-3">Filing Date</th>
                        <th class="p-3">Claim Emergency Context Particulars</th>
                        <th class="p-3 text-center">Workflow Status</th>
                        <th class="p-3 text-right">Disbursed Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-600 font-semibold">
                    @forelse($recentWelfareClaims as $claim)
                        <tr class="hover:bg-slate-50/50">
                            <td class="p-3 font-mono text-gray-400 text-[11px]">{{ \Carbon\Carbon::parse($claim->created_at)->format('d M Y') }}</td>
                            <td class="p-3 text-gray-700 font-medium max-w-xs leading-normal">{{ $claim->incident_description ?? $claim->reason }}</td>
                            <td class="p-3 text-center">
                                <span class="px-2 py-0.5 font-mono text-[9px] uppercase font-black rounded border {{ $claim->status === 'approved' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                    {{ $claim->status }}
                                </span>
                            </td>
                            <td class="p-3 font-mono text-right text-gray-900 font-black">KES {{ number_format($claim->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-6 text-center text-gray-400 italic font-medium">No welfare pool claim payouts recorded against this member profile.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>



        <!-- 🗂️ TIMELINE MODULE 3: CREDIT REPAYMENTS RECOVERY LOG CLOSING CORNER BOX ABOVE... -->
    </div>

    <!-- 🚀 ADDED SEGMENT: ADMINISTRATIVE ACCOUNTS LIQUIDATION CLOSURE AUDIT LEDGER ROW -->
    @if($borrower->borrower_status === 'inactive' && $exitAuditLog)
        <div class="bg-white rounded-xl shadow border border-red-100 overflow-hidden mt-6 animate-fadeIn">
            <div class="p-4 bg-red-50/40 border-b border-red-100/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="font-black text-red-950 text-xs uppercase tracking-wider flex items-center gap-1.5">
                        🛡️ Institutional Accounts Liquidation Audit Trace
                    </h3>
                    <p class="text-[10px] text-red-700 mt-0.5 leading-normal font-medium">This membership profile has been closed out. Below are the statutory parameters committed during account liquidation.</p>
                </div>
                <!-- Action Link Shortcut Certificate -->
                <a href="{{ route('borrowers.exit.pdf', $borrower->id) }}" class="bg-white hover:bg-red-50 text-red-700 font-bold border border-red-200 text-[10px] px-3 py-1.5 rounded-lg transition shadow-3xs inline-flex items-center gap-1">
                    🖨️ Download Clearance Certificate PDF
                </a>
            </div>

            <div class="p-5 font-semibold text-xs text-gray-700 bg-white grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 border-b border-gray-100">
                <div>
                    <span class="text-[10px] font-bold text-gray-400 block uppercase tracking-wide">Liquidation Processing Date</span>
                    <span class="font-mono text-gray-900 mt-1 block">📅 {{ \Carbon\Carbon::parse($exitAuditLog->exit_date)->format('d M Y') }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-gray-400 block uppercase tracking-wide">Settlement Payout Channel</span>
                    <span class="text-gray-900 mt-1 block uppercase font-mono">🟢 {{ str_replace('_', ' ', $exitAuditLog->payout_channel) }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-gray-400 block uppercase tracking-wide">Voucher Clearance Ref Code</span>
                    <span class="font-mono text-blue-600 font-black mt-1 block uppercase">{{ $exitAuditLog->transaction_code }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-gray-400 block uppercase tracking-wide">Retained Welfare Capital Pool</span>
                    <span class="font-mono text-red-600 font-black mt-1 block">KES 0.00 <span class="text-[9px] font-bold text-gray-400 font-sans tracking-tight">(Non-Refunded)</span></span>
                </div>
            </div>

            <!-- Balanced double entry metadata numbers -->
            <div class="p-5 bg-gray-50/50 border-b border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs font-bold text-gray-600">
                <div class="p-3 bg-white border rounded-xl shadow-3xs">
                    <span class="text-[9px] font-bold text-gray-400 block uppercase">Shares Refunded Value (70%)</span>
                    <span class="font-mono text-sm text-green-600 font-black mt-0.5 block">+ KES {{ number_format($exitAuditLog->total_shares_withdrawn, 2) }}</span>
                </div>
                <div class="p-3 bg-white border rounded-xl shadow-3xs">
                    <span class="text-[9px] font-bold text-gray-400 block uppercase">Outstanding Debt Extinguished</span>
                    <span class="font-mono text-sm text-red-600 font-black mt-0.5 block">- KES {{ number_format($exitAuditLog->outstanding_loan_offset + $exitAuditLog->unpaid_penalties_offset, 2) }}</span>
                </div>
                <div class="p-3 bg-white border rounded-xl shadow-3xs">
                    <span class="text-[9px] font-bold text-gray-400 block uppercase">Net Checkout Refund Issued</span>
                    <span class="font-mono text-sm text-blue-600 font-black mt-0.5 block">KES {{ number_format($exitAuditLog->net_cash_refunded, 2) }}</span>
                </div>
            </div>

            <!-- Resolution summary extract section block -->
            <div class="p-4 bg-slate-50 text-gray-600 border-t border-gray-100">
                <span class="text-[9px] font-bold text-gray-400 block uppercase tracking-wider">Board Resolution Authorization Extract Notes:</span>
                <p class="text-[11px] leading-relaxed mt-1 italic font-medium font-serif text-slate-700">
                    "{{ $exitAuditLog->exit_reason_minutes }}"
                </p>
                <div class="text-[9px] text-gray-400 font-bold font-mono mt-2 border-t pt-2 border-slate-200/40">
                    🔒 AUDITED ARCHIVE SIGNATURE CODE: MD5-{{ md5($exitAuditLog->id . $exitAuditLog->exit_date) }} | AUTHORIZED BY CONTROLLER ID: #{{ $exitAuditLog->authorized_by_user_id }}
                </div>
            </div>
        </div>
    @endif

</div> <!-- Closes space-y-6 parent division container wrapper safely -->
@endsection
