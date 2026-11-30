@extends('layouts.erp')

@section('title', 'Contributions Control Center')

@section('content')

<div x-data="{
    openCreate: false,
    openEdit: false,
    selectedContribution: null
}" class="space-y-6">

    {{-- 🔥 PINNED HEADER WRAPPER: Locks only the title and period banners to the top --}}
    <div class="sticky top-0 z-30 bg-gray-100 pt-1 pb-2 space-y-4 shadow-3xs">

        {{-- B. PERIOD ACCOUNTING BANNER STRIP --}}
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl p-4 shadow flex justify-between items-center">
            <div>
                <h2 class="text-sm font-bold">Collections Operational Desk</h2>
                <p class="text-[11px] text-blue-100 mt-0.5">Monitor monthly fund pool performance constraints dynamically.</p>
            </div>
            <div class="text-right">
                <p class="text-[9px] text-blue-100 uppercase font-bold tracking-wider">Current Period</p>
                <p class="text-base font-black">{{ now()->format('F Y') }}</p>
            </div>
        </div>

    </div>

    {{-- ==========================================================================
         LOWER CONTENT AREA: 5 Shortcuts, KPI grids, and charts scroll smoothly here
         ========================================================================== --}}

    {{-- 1. UNIFORM 5-BUTTON DESK MENU UTILITY GRID MATRIX (SCROLLABLE NOW) --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <button @click="openCreate = true" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs p-4 rounded-xl text-center shadow-sm flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">💰</span> <span>New Contribution</span>
        </button>
        
        <a href="{{ route('contributions.schedules') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">📋</span> <span>Compliance Center</span>
        </a>
        
        <a href="{{ route('contributions.ledger') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">📖</span> <span>Contribution Ledger</span>
        </a>
        
        <a href="{{ route('contributions.arrears') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">🚨</span> <span>Arrears Management</span>
        </a>
        
        <a href="{{ route('reports.index') }}" class="bg-gradient-to-br from-indigo-50 to-blue-50 hover:from-indigo-100 hover:to-blue-100 text-blue-900 font-bold text-xs p-4 rounded-xl text-center border border-blue-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">📈</span> <span>Savings Analytics</span>
        </a>
    </div>

        <!-- PLACE RIGHT BELOW YOUR FIXED 5 SHORTCUT BUTTONS BLOCK ROW -->
    <div class="flex justify-end px-1 print:hidden">
        <a href="{{ route('contributions.yearly_summary') }}" class="text-xs font-bold text-blue-600 hover:underline flex items-center gap-1">
            📊 Open Advanced Yearly Collections Matrix Summary Report →
        </a>
    </div>


    {{-- 8-CARD FINANCIAL KPI MATRIX GRID --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">This Month Total</p>
            <p class="text-base font-black text-green-600 mt-1">KES {{ number_format($monthlyTotal, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Expected This Month</p>
            <p class="text-base font-black text-indigo-600 mt-1">KES {{ number_format($expectedCollections, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Members Paid</p>
            <p class="text-base font-black text-blue-600 mt-1">{{ $paidCount }} Accounts</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Members Pending</p>
            <p class="text-base font-black text-red-600 mt-1">{{ $pendingCount }} Profiles</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Collection Rate</p>
                <p class="text-base font-black text-emerald-600 mt-1">{{ number_format($collectionRate, 1) }}%</p>
            </div>
            <div class="w-full bg-gray-100 h-1.5 rounded-full overflow-hidden mt-2 shadow-inner">
                <div class="bg-emerald-500 h-full transition-all duration-500" style="width: {{ min(100, $collectionRate) }}%"></div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Cumulative Shares</p>
            <p class="text-base font-black text-slate-800 mt-1">KES {{ number_format($totalCumulativeShares, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Cumulative Insurance</p>
            <p class="text-base font-black text-slate-800 mt-1">KES {{ number_format($totalCumulativeInsurance, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-indigo-100 bg-indigo-50/5">
            <p class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider">Total Cumulative Fund</p>
            <p class="text-base font-black text-indigo-700 mt-1">KES {{ number_format($totalCumulativeFunds, 2) }}</p>
        </div>
    </div>


    {{-- TABLE SHEET REGISTRY DIRECTORY PANEL --}}
    <div class="space-y-3">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h3 class="font-bold text-gray-700 text-sm">Contribution Ledger Activity Log</h3>
            <form method="GET" class="flex gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="Type member name..." class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-blue-500 w-56">
                <button class="bg-gray-800 text-white text-xs font-bold px-4 py-1.5 rounded-lg hover:bg-black transition">Search</button>
            </form>
        </div>

        <!-- STANDARDIZED REUSABLE COMPONENT TABLE INTERFACE -->
        <x-chama-table :headers="['Member Profile', 'Total Paid', 'Shares Allocation', 'Insurance Pool', 'Period', 'Allocation Type', 'Payment Status', 'Date Mapped', 'Actions']">
            @forelse($contributions as $c)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3 font-bold text-gray-900 text-xs">{{ $c->borrower->full_name }}</td>
                    <td class="p-3 text-xs font-semibold">KES {{ number_format($c->amount, 2) }}</td>
                    <td class="p-3 text-xs font-bold text-green-600">KES {{ number_format($c->shares_amount, 2) }}</td>
                    <td class="p-3 text-xs font-bold text-blue-600">KES {{ number_format($c->insurance_amount, 2) }}</td>
                    <td class="p-3 text-xs font-mono text-gray-500">{{ $c->period }}</td>
                    <td class="p-3">
                        <span class="bg-blue-50 text-blue-700 border border-blue-100 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider">{{ $c->type }}</span>
                    </td>
                    <td class="p-3">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border uppercase tracking-wide
                            {{ $c->status === 'paid' ? 'bg-green-50 text-green-700 border-green-200' : ($c->status === 'partial' ? 'bg-yellow-50 text-yellow-700 border-yellow-200' : 'bg-red-50 text-red-700 border-red-200') }}">
                            {{ $c->status }}
                        </span>
                    </td>
                    <td class="p-3 text-xs text-gray-400 font-medium">{{ \Carbon\Carbon::parse($c->contribution_date)->format('d M Y') }}</td>
                    <td class="p-3 text-right">
                        <div class="flex justify-end items-center gap-2">
                            <a href="{{ route('contributions.receipt', $c->id) }}" class="text-base" title="Print Invoice">🧾</a>
                            <button @click='openEdit = true; selectedContribution = @json($c)' class="text-base" title="Edit row">✏️</button>
                            <form action="{{ route('contributions.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete record entry permanently?')">
                                @csrf @method('DELETE')
                                <button class="text-base">🗑️</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="p-8 text-center text-gray-400 italic font-medium">No contribution files matched the parameters inside local database rows.</td>
                </tr>
            @endforelse
        </x-chama-table>
        
        <div class="pt-1">{{ $contributions->links() }}</div>
    </div>


    {{-- UNIFORM ERP SYSTEM Hub INTRO RIBBON HEADER BANNER (IN THE MIDDLE) --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Contributions Control Center
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Manage member collections, compliance tracking, and ledger entries.
            </p>
        </div>
        
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg text-right">
            Active Registry: {{ number_format(\App\Models\Contribution::count()) }} Posting Entries
        </div>
    </div>


    {{-- LOWER BALANCING GRIDS: AT-A-GLANCE ATTENDANCE FLOWS --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 space-y-3">
            <h3 class="font-bold text-green-700 text-xs uppercase tracking-wider px-1">Verified Paid Members This Month</h3>
            <ul class="space-y-1.5 max-h-60 overflow-y-auto text-xs font-semibold text-gray-700">
                @forelse($paidMembers as $m)
                    <li class="p-2.5 bg-green-50/50 rounded-lg border border-green-100 flex items-center gap-2">🟢 {{ $m->full_name }}</li>
                @empty
                    <li class="p-4 text-center text-gray-400 italic">No contribution transactions logged this month yet.</li>
                @endforelse
            </ul>
        </div>

        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 space-y-3">
            <h3 class="font-bold text-red-700 text-xs uppercase tracking-wider px-1">Pending Collections Outstanding</h3>
            <ul class="space-y-1.5 max-h-60 overflow-y-auto text-xs font-semibold text-gray-700">
                @forelse($pendingMembers as $m)
                    <li class="p-2.5 bg-red-50/50 rounded-lg border border-red-100 flex justify-between items-center">
                        <span>🔴 {{ $m->full_name }}</span>
                        <span class="text-[9px] font-black tracking-wider text-red-600 bg-white border border-red-200 px-2 py-0.5 rounded-md">PENDING</span>
                    </li>
                @empty
                    <li class="p-4 text-center text-emerald-600 font-bold bg-emerald-50/30 border border-dashed border-emerald-100 rounded-xl">
                        Everyone has cleared their ledger requirements! 🎉
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

        {{-- TOP CONTRIBUTORS HIGHLIGHT CLUSTER --}}
    <div class="bg-white p-6 rounded-xl shadow border border-gray-100 space-y-4">
        <div>
            <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Top Cumulative Contributors</h2>
            <p class="text-xs text-gray-400">Total transaction value rankings since enrollment.</p>
        </div>
        
        <!-- Clean responsive grid to keep rank boxes uniform -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-medium text-gray-700">
            @forelse($topContributors as $index => $contributor)
                <div class="p-3 bg-gray-50 border border-gray-300 rounded-xl flex justify-between items-center shadow-xs">
                    <div>
                        <div class="font-bold text-gray-900">
                            #{{ $index + 1 }} {{ $contributor->borrower->full_name }}
                        </div>
                        <div class="text-[10px] text-gray-400 mt-0.5 font-normal">Active Member Ranking</div>
                    </div>
                    <div class="font-black text-green-600 text-sm">
                        KES {{ number_format($contributor->total, 2) }}
                    </div>
                </div>
            @empty
                <div class="col-span-3 p-4 text-center text-gray-400 italic bg-gray-50 rounded-xl border border-dashed border-gray-200">
                    No ranking sets calculated yet.
                </div>
            @endforelse
        </div>
    </div>


    {{-- ALPINE DIALOG MODAL SLOTS INTERFACES --}}
    @include('contributions.partials.modals')

</div>

@endsection
