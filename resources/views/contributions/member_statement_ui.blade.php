@extends('layouts.erp')

@section('title', 'Member Financial Statement')

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'contributions' }">

    {{-- 1. TOP HEADER BANNER --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Member Financial Statement Desk</h2>
            <p class="text-xs text-gray-500 mt-0.5">Complete chronological passbook covering contributions, running shares/insurance ledgers, loans, and welfare claims.</p>
        </div>

        @if($borrower)
            <div class="flex items-center gap-2">
                <a href="{{ route('borrowers.show', $borrower->id) }}"
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-3.5 py-2 rounded-xl border border-gray-300 transition">
                    👤 Member Profile
                </a>
                <a href="{{ route('contributions.member.statement', ['borrower' => $borrower->id, 'from_date' => $fromDate, 'to_date' => $toDate]) }}"
                   class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2 rounded-xl shadow-sm transition flex items-center gap-1.5">
                    🖨️ Download Statement PDF
                </a>
            </div>
        @endif
    </div>

    {{-- 2. MEMBER & DATE RANGE FILTER BAR --}}
    <div class="bg-white p-4 rounded-xl shadow-xs border border-gray-100">
        <form method="GET" action="{{ route('member.statements.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-xs">
            <div class="lg:col-span-2">
                <label class="block font-bold text-gray-600 mb-1">Select Chama Member *</label>
                <select name="borrower_id" onchange="this.form.submit()"
                        class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 font-bold text-gray-800 focus:ring-2 focus:ring-blue-500">
                    @foreach($borrowers as $m)
                        <option value="{{ $m->id }}" {{ ($borrower && $borrower->id == $m->id) ? 'selected' : '' }}>
                            👤 {{ $m->full_name }} ({{ $m->contact_no }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-gray-600 mb-1">From Date (Optional)</label>
                <input type="date" name="from_date" value="{{ $fromDate }}"
                       class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 font-medium text-gray-700">
            </div>

            <div>
                <label class="block font-bold text-gray-600 mb-1">To Date (Optional)</label>
                <input type="date" name="to_date" value="{{ $toDate }}"
                       class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 font-medium text-gray-700">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 bg-slate-800 hover:bg-black text-white font-bold py-2 px-4 rounded-xl transition">
                    🔍 Apply
                </button>
                @if($fromDate || $toDate)
                    <a href="{{ route('member.statements.index', ['borrower_id' => $borrower?->id]) }}"
                       class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2 px-3 rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($borrower)
        {{-- 3. MEMBER ACCOUNT METADATA & 5-CARD FINANCIAL SNAPSHOT --}}
        <div class="bg-slate-900 text-white p-4 rounded-xl shadow flex flex-wrap items-center justify-between gap-4 text-xs">
          <div class="flex flex-wrap items-center gap-y-1">
              <span><span class="text-slate-400">Member:</span> <strong class="text-white">{{ $borrower->full_name }}</strong></span>
              <span class="text-slate-600 mx-3">|</span>
              <span><span class="text-slate-400">Phone:</span> <span class="font-mono font-bold text-blue-300">{{ $borrower->contact_no ?? 'N/A' }}</span></span>
              <span class="text-slate-600 mx-3">|</span>
              <span><span class="text-slate-400">National ID:</span> <span class="font-mono">{{ $borrower->tax_id ?? 'N/A' }}</span></span>
              <span class="text-slate-600 mx-3">|</span>
              <span><span class="text-slate-400">Joined:</span> <span class="font-mono">{{ $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date)->format('d M Y') : 'N/A' }}</span></span>
          </div>

            <div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ strtolower($borrower->borrower_status ?? 'active') === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-red-500/20 text-red-300 border border-red-400/30' }}">
                    {{ strtoupper($borrower->borrower_status ?? 'ACTIVE') }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-green-500">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Net Shares Equity</p>
                <h3 class="text-base font-black text-green-600 mt-1">{{ $currency }} {{ number_format($summary['net_shares'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-blue-500">
              <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Insurance Contributions</p>
              <h3 class="text-base font-black text-blue-600 mt-1">{{ $currency }} {{ number_format($summary['net_insurance'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-indigo-500">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Loans Issued</p>
                <h3 class="text-base font-black text-indigo-600 mt-1">{{ $currency }} {{ number_format($summary['total_loans'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-red-500">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Outstanding Loan Debt</p>
                <h3 class="text-base font-black text-red-600 mt-1">{{ $currency }} {{ number_format($summary['loan_balance'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-amber-500">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Welfare Claims Paid</p>
                <h3 class="text-base font-black text-amber-600 mt-1">{{ $currency }} {{ number_format($summary['approved_welfare'] ?? 0, 2) }}</h3>
            </div>
        </div>

        {{-- 4. INTERACTIVE STATEMENT TABS --}}
        <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="border-b bg-gray-50 px-4 pt-3 flex flex-wrap gap-2 text-xs font-bold">
                <button type="button" @click="activeTab = 'contributions'"
                        :class="activeTab === 'contributions' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-2xs' : 'text-gray-500 hover:text-gray-800'"
                        class="px-4 py-2.5 rounded-t-lg transition">
                    💳 Receipts History ({{ $contributions->count() }})
                </button>
                <button type="button" @click="activeTab = 'shares_ledger'"
                        :class="activeTab === 'shares_ledger' ? 'bg-white text-green-700 border-t-2 border-green-600 shadow-2xs' : 'text-gray-500 hover:text-gray-800'"
                        class="px-4 py-2.5 rounded-t-lg transition">
                    📈 Shares Running Ledger ({{ $shareEntries->count() }})
                </button>
                <button type="button" @click="activeTab = 'insurance_ledger'"
                        :class="activeTab === 'insurance_ledger' ? 'bg-white text-indigo-700 border-t-2 border-indigo-600 shadow-2xs' : 'text-gray-500 hover:text-gray-800'"
                        class="px-4 py-2.5 rounded-t-lg transition">
                    🛡️ Insurance Running Ledger ({{ $insuranceEntries->count() }})
                </button>
                <button type="button" @click="activeTab = 'loans'"
                        :class="activeTab === 'loans' ? 'bg-white text-red-700 border-t-2 border-red-600 shadow-2xs' : 'text-gray-500 hover:text-gray-800'"
                        class="px-4 py-2.5 rounded-t-lg transition">
                    🏦 Loans & Repayments ({{ $loans->count() }})
                </button>
            </div>

            {{-- TAB 1: RECEIPTS HISTORY --}}
            <div x-show="activeTab === 'contributions'" class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Receipt No.</th>
                            <th class="px-4 py-3 text-left">Ref Code</th>
                            <th class="px-4 py-3 text-left">Period</th>
                            <th class="px-4 py-3 text-left">Type</th>
                            <th class="px-4 py-3 text-right">Shares</th>
                            <th class="px-4 py-3 text-right">Insurance</th>
                            <th class="px-4 py-3 text-right">Gross Amount</th>
                            <th class="px-4 py-3 text-center">Receipt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($contributions as $c)
                            <tr class="hover:bg-gray-50/50 {{ $c->is_reversed ? 'bg-red-50/30 line-through opacity-70' : '' }}">
                                <td class="px-4 py-3 font-mono text-gray-600">{{ \Carbon\Carbon::parse($c->contribution_date)->format('d M Y') }}</td>
                                <td class="px-4 py-3 font-mono font-bold text-blue-600">{{ $c->receipt_no }}</td>
                                <td class="px-4 py-3 font-mono uppercase text-gray-700">{{ $c->transaction_code ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono font-bold">{{ $c->period }}</td>
                                <td class="px-4 py-3 uppercase"><span class="bg-gray-100 px-2 py-0.5 rounded text-[10px] font-bold">{{ $c->type }}</span></td>
                                <td class="px-4 py-3 text-right font-mono text-green-600">{{ number_format($c->shares_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-blue-600">{{ number_format($c->insurance_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono font-black text-gray-900">{{ number_format($c->amount, 2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <a href="{{ route('contributions.receipt', $c->id) }}" target="_blank" class="text-xs font-bold text-emerald-700 hover:underline">🖨️</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="p-8 text-center text-gray-400 italic">No contribution receipts found for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- TAB 2: SHARES RUNNING LEDGER --}}
            <div x-show="activeTab === 'shares_ledger'" x-cloak class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Type</th>
                            <th class="px-4 py-3 text-left">Description</th>
                            <th class="px-4 py-3 text-right">Credit (+)</th>
                            <th class="px-4 py-3 text-right">Debit (-)</th>
                            <th class="px-4 py-3 text-right">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($shareEntries as $row)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-4 py-3 font-mono text-gray-600">{{ $row->transaction_date }}</td>
                                <td class="px-4 py-3 uppercase font-bold text-[10px]">{{ $row->transaction_type }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $row->description }}</td>
                                <td class="px-4 py-3 text-right font-mono text-green-600 font-bold">{{ $row->credit > 0 ? number_format($row->credit, 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono text-red-600 font-bold">{{ $row->debit > 0 ? number_format($row->debit, 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono font-black text-gray-900">{{ number_format($row->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-8 text-center text-gray-400 italic">No share ledger entries found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- TAB 3: INSURANCE RUNNING LEDGER --}}
            <div x-show="activeTab === 'insurance_ledger'" x-cloak class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Type</th>
                            <th class="px-4 py-3 text-left">Description</th>
                            <th class="px-4 py-3 text-right">Credit (+)</th>
                            <th class="px-4 py-3 text-right">Debit (-)</th>
                            <th class="px-4 py-3 text-right">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($insuranceEntries as $row)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-4 py-3 font-mono text-gray-600">{{ $row->transaction_date }}</td>
                                <td class="px-4 py-3 uppercase font-bold text-[10px]">{{ $row->transaction_type }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $row->description }}</td>
                                <td class="px-4 py-3 text-right font-mono text-blue-600 font-bold">{{ $row->credit > 0 ? number_format($row->credit, 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono text-red-600 font-bold">{{ $row->debit > 0 ? number_format($row->debit, 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono font-black text-gray-900">{{ number_format($row->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-8 text-center text-gray-400 italic">No insurance ledger entries found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- TAB 4: LOANS & REPAYMENTS --}}
            <div x-show="activeTab === 'loans'" x-cloak class="p-4 space-y-6">
                <div>
                    <h4 class="font-bold text-gray-700 text-xs uppercase mb-2">Loan Accounts</h4>
                    <div class="overflow-x-auto border rounded-lg">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-100 text-gray-600 border-b">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Disbursed Date</th>
                                    <th class="px-4 py-2.5 text-right">Principal</th>
                                    <th class="px-4 py-2.5 text-right">Interest</th>
                                    <th class="px-4 py-2.5 text-right">Balance</th>
                                    <th class="px-4 py-2.5 text-center">Status</th>
                                    <th class="px-4 py-2.5 text-center">Schedule</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($loans as $loan)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono">{{ $loan->disbursement_date ? \Carbon\Carbon::parse($loan->disbursement_date)->format('d M Y') : 'Pending' }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold">{{ number_format($loan->amount, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ number_format($loan->interest_amount, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-black text-red-600">{{ number_format($loan->balance, 2) }}</td>
                                        <td class="px-4 py-2.5 text-center uppercase font-bold text-[10px]">{{ $loan->loan_status ?? $loan->application_status }}</td>
                                        <td class="px-4 py-2.5 text-center">
                                            <a href="{{ route('repayments.show', $loan->id) }}" class="text-blue-600 font-bold hover:underline">View →</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="p-6 text-center text-gray-400 italic">No loan accounts found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h4 class="font-bold text-gray-700 text-xs uppercase mb-2">Loan Repayment Receipts</h4>
                    <div class="overflow-x-auto border rounded-lg">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-100 text-gray-600 border-b">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Payment Date</th>
                                    <th class="px-4 py-2.5 text-left">Receipt No.</th>
                                    <th class="px-4 py-2.5 text-right">Principal</th>
                                    <th class="px-4 py-2.5 text-right">Interest</th>
                                    <th class="px-4 py-2.5 text-right">Fines</th>
                                    <th class="px-4 py-2.5 text-right">Total Paid</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($repayments as $rep)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono">{{ \Carbon\Carbon::parse($rep->payment_date)->format('d M Y') }}</td>
                                        <td class="px-4 py-2.5 font-mono font-bold text-blue-600">{{ $rep->receipt_number ?? 'REC-'.$rep->id }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ number_format($rep->principal_paid ?? 0, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-emerald-600">{{ number_format($rep->interest_paid ?? 0, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-amber-600">{{ number_format($rep->fines_paid ?? 0, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-black">{{ number_format($rep->amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="p-6 text-center text-gray-400 italic">No loan repayments recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection

