@extends('layouts.erp')

@section('title', 'Deni Credit Workspace Center')

@section('content')
<div class="space-y-6 max-w-6xl mx-auto mt-2">

    <!-- FLASH MESSAGES HANDLING RIBBON -->
    @if(session('success'))
        <div class="p-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 rounded-xl shadow-3xs text-xs font-bold animate-fadeIn">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-red-100 border-l-4 border-red-500 text-red-800 rounded-xl shadow-3xs text-xs font-bold animate-fadeIn">
            🛑 {{ session('error') }}
        </div>
    @endif

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100 animate-fadeIn">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Deni Lifecycle Operations Desk</h2>
            <p class="text-xs text-gray-500 mt-0.5">Automated workspace to track credit requests, authorize group vault disbursements, and log member installments [source: 2].</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('deni.malipo.create') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-3xs flex items-center gap-1.5">
                💵 Capture New Malipo
            </a>
            <a href="{{ route('deni.create') }}" class="bg-slate-900 hover:bg-black text-white font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-3xs flex items-center gap-1.5">
                📝 Draft New Deni Request
            </a>
        </div>
    </div>

    <!-- 📊 CREDIT POOLS PORTFOLIO INDICATOR CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Card 1: Active Outstanding Debt -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-red-500">
            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Total Active Outstanding Portfolio</span>
            <h2 class="text-base font-mono font-black text-slate-800 mt-1">KES {{ number_format($totalActiveDebt, 2) }}</h2>
            <span class="text-[9px] text-red-500 font-bold mt-1 block">⚠️ Running group capital at risk risk</span>
        </div>

        <!-- Card 2: Pending Review Applications -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-amber-500">
            <span class="text-[10px] text-amber-900 font-bold uppercase tracking-wider">Awaiting Board Vetting</span>
            <h2 class="text-base font-mono font-black text-amber-600 mt-1">{{ $pendingApprovalsCount }} Applications</h2>
            <span class="text-[9px] text-gray-400 mt-1 block">Requires executive authorization approval signature links</span>
        </div>

        <!-- Card 3: True Running Vault Liquidity -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-blue-500">
            <span class="text-[10px] text-blue-900 font-bold uppercase tracking-wider">Available Payout Liquidity</span>
            <h2 class="text-base font-mono font-black text-blue-600 mt-1">KES {{ number_format($vaultBalance, 2) }}</h2>
            <span class="text-[9px] text-gray-400 mt-1 block">True cash standing inside central reserve till vault table</span>
        </div>
    </div>

    <!-- 🗂️ MASTER DATA REGISTER DATA GRID -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden mt-6">
        <div class="p-4 bg-gray-50 border-b">
            <h4 class="font-black text-slate-800 text-xs uppercase tracking-wider">Deni Applications & Credit Lifecycle Index Register</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-gray-100/80 text-gray-500 font-bold border-b text-[10px] uppercase tracking-wide">
                    <tr>
                        <th class="p-3">Deni Contract Ref</th>
                        <th class="p-3">Member Beneficiary</th>
                        <th class="p-3 text-right">Requested Amount</th>
                        <th class="p-3 text-right">Outstanding Balance</th>
                        <th class="p-3">Maturity Date</th>
                        <th class="p-3 text-center">Approval State</th>
                        <th class="p-3 text-center">Vault Standing</th>
                        <th class="p-3 text-right print:hidden">Administrative Actions Workflow</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-600 font-semibold font-mono">
                    @forelse($deniApplications as $d)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="p-3 text-slate-900 font-bold font-sans">#DENI-{{ $d->id }}</td>
                            <td class="p-3 font-sans text-gray-900">
                                <div class="font-bold">{{ $d->member->firstname }} {{ $d->member->lastname }}</div>
                                <div class="text-[10px] font-mono text-gray-400 font-medium">{{ $d->member->tax_id }}</div>
                            </td>
                            <td class="p-3 text-right text-slate-800">KES {{ number_format($d->amount_requested, 2) }}</td>
                            <td class="p-3 text-right font-black {{ $d->outstanding_balance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                KES {{ number_format($d->outstanding_balance, 2) }}
                            </td>
                            <td class="p-3 font-sans text-gray-500">
                                {{ $d->maturity_date ? \Carbon\Carbon::parse($d->maturity_date)->format('d M Y') : '⏳ Pending Payout' }}
                            </td>
                            <td class="p-3 text-center font-sans">
                                <span class="px-2 py-0.5 text-[9px] uppercase font-black rounded border {{ $d->approval_status === 'approved' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                    {{ $d->approval_status }}
                                </span>
                            </td>
                            <td class="p-3 text-center font-sans">
                                <span class="px-2 py-0.5 text-[9px] uppercase font-black rounded border {{ $d->deni_status === 'active' ? 'bg-blue-50 text-blue-700 border-blue-200' : ($d->deni_status === 'settled' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-gray-100 text-gray-500') }}">
                                    {{ str_replace('_', ' ', $d->deni_status) }}
                                </span>
                            </td>
                            <td class="p-3 text-right print:hidden font-sans">
                                <div class="flex justify-end gap-1.5">
                                    <!-- Action 1: Authorize Board Approval -->
                                    @if($d->approval_status === 'pending')
                                        <form method="POST" action="{{ route('deni.approve', $d->id) }}">
                                            @csrf
                                            <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold text-[10px] px-2.5 py-1 rounded shadow-3xs uppercase tracking-wide">
                                                ✍️ Approve
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Action 2: Trigger Central Vault Payout Disbursement Outflow -->
                                    @if($d->approval_status === 'approved' && $d->deni_status === 'not_disbursed')
                                        <form method="POST" action="{{ route('deni.disburse', $d->id) }}" onsubmit="return confirm('⚠️ CENTRAL RESEVE PAYOUT CONFIRMATION: Clicking confirm immediately issues a liquid cash drawdown subtraction out from the group treasury reserves. Proceed?')">
                                            @csrf
                                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-[10px] px-2.5 py-1 rounded shadow-3xs uppercase tracking-wide">
                                                💵 Disburse Cash
                                            </button>
                                        </form>
                                    @endif

                                    @if($d->deni_status === 'settled')
                                        <span class="text-green-600 text-[11px] italic font-medium">🎉 Fully Cleared</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-16 text-center text-gray-400 italic font-medium font-sans">
                                <span class="text-3xl block mb-2">💸</span>
                                No Swahili Deni credit records found matching your current dataset tracking criteria rows.<br>
                                <span class="text-[10px] not-italic font-normal text-gray-400 mt-1 block">Click "Draft New Deni Request" to submit a fresh application.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Links footer block element container -->
        @if($deniApplications->hasPages())
        {{ $deniApplications->links() }} 
@endif 
@endsection
