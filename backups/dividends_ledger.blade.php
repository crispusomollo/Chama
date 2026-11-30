@extends('layouts.erp')

@section('title', 'Master Dividend Payouts Directory')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER CONTROL NAVIGATION RIBBON ROW -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden animate-fadeIn">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Master Dividend Payouts Registry</h2>
            <p class="text-xs text-gray-500 mt-0.5">Chronological record tracking executive profit pool disbursements, percentage allocations, and member ledger releases.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-2xs">
            ← Back to Control Hub
        </a>
    </div>

    <!-- 📊 RECONCILED DYNAMIC SUMMARY METRICS CARDS ROW -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- KPI 1: Gross Total Distributed Profits Volume -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 border-l-4 border-green-500 animate-fadeIn">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Gross Profit Distributed</p>
            <h2 class="text-base font-black text-green-600 mt-1">{{ $currency }} {{ number_format($grossDistributedVolume, 2) }}</h2>
        </div>

        <!-- KPI 2: Total Distinct Allocation Actions Issued -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 border-l-4 border-blue-500 animate-fadeIn">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Total Ledger Credits Released</p>
            <h2 class="text-base font-black text-slate-800 mt-1">{{ $totalAllocationsIssued }} Disbursed Slices</h2>
        </div>

        <!-- KPI 3: Unique Beneficiaries Array Count -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 border-l-4 border-purple-500 animate-fadeIn">
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Unique Members Benefited</p>
            <h2 class="text-base font-black text-purple-600 mt-1">{{ $uniqueMembersBenefited }} Registered Members</h2>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 🗂️ MASTER CHRONOLOGICAL DIVIDENDS DATATABLE -->
    <!-- ========================================== -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-gray-50 border-b flex justify-between items-center">
            <div>
                <h3 class="font-bold text-gray-800 text-sm">Disbursed Dividend Allocations Ledger</h3>
                <p class="text-[11px] text-gray-400 mt-0.5 font-medium leading-normal">Tracing direct capital injections calculated proportionally via membership shares weight.</p>
            </div>
            <span class="text-[10px] bg-slate-900 text-slate-100 px-2 py-0.5 rounded font-mono font-bold">LEDGER ID: DIV_STATEMENT</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-100 text-gray-600 border-b font-bold">
                    <tr>
                        <th class="px-4 py-3">Voucher Trans ID</th>
                        <th class="px-4 py-3">Release Date</th>
                        <th class="px-4 py-3">Beneficiary Profile Target</th>
                        <th class="px-4 py-3 text-right">Credit Payout Size</th>
                        <th class="px-4 py-3">Description Memo Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white font-medium text-gray-700">
                    @forelse($payouts as $p)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-4 py-3.5 font-bold font-mono text-gray-400">#TX-{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-3.5 font-mono text-gray-500">
                                {{ \Carbon\Carbon::parse($p->transaction_date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">
                                👤 {{ $p->borrower ? ($p->borrower->firstname . ' ' . $p->borrower->lastname) : 'Chama Admin Pool' }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-black text-green-600 font-mono text-xs">
                                + {{ number_format($p->credit, 2) }}
                            </td>
                            <td class="px-4 py-3.5 text-gray-500 max-w-sm truncate leading-normal">
                                {{ $p->description }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No proportional dividend disbursements located inside historical database records.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payouts->hasPages())
            <div class="p-3 border-t bg-gray-50/50 flex justify-end">
                {{ $payouts->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

