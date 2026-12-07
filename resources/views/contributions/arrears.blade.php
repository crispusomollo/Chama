@extends('layouts.erp')

@section('title', 'Arrears Management')

@section('content')
<div class="space-y-6">

    {{-- 🔥 1. TOP ACTION UTILITY TOOLBAR STRIP ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Arrears Management Center</h2>
            <p class="text-xs text-gray-500 mt-0.5">Monitor overdue contributions, track unpaid default balances, and check risk performance lines.</p>
        </div>
        
        <!-- SIDE-BY-SIDE COLOR-CODED DOWNLOAD BUTTON CLUSTERS -->
        <div class="flex items-center gap-2">
            <a href="{{ route('contributions.arrears.excel', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 font-sans">
                📥 Export to Excel
            </a>

            <a href="{{ route('contributions.arrears.pdf', request()->query()) }}" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 font-sans">
                🖨️ Export to PDF
            </a>

            <a href="{{ route('contributions.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Main Desk
            </a>
        </div>
    </div>

    {{-- 🔥 2. DYNAMIC INTRO RIBBON BANNER STRIP --}}
    @php
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp
    <div class="bg-gradient-to-r from-red-600 to-orange-600 text-white rounded-xl p-5 shadow flex justify-between items-center">
        <div>
            <h2 class="text-base font-bold">Defaulters & Arrears Aging Desk</h2>
            <p class="text-xs text-red-100 mt-0.5">Overview tracking outstanding risk balances and penalty pools across accounting timelines.</p>
        </div>
        <div class="text-right">
            <p class="text-[10px] text-red-100 uppercase font-bold tracking-wider">Default Risk Level</p>
            <p class="text-xl font-black">EXPOSURE TRACED</p>
        </div>
    </div>

        {{-- 4-COLUMN FINANCIAL ARREARS KPI MATRIX GRID --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Overdue Accounts Count</p>
            <h2 class="text-xl font-black text-red-600 mt-1">{{ $totalOverdueMembers }} Members</h2>
            <p class="text-[11px] font-semibold text-gray-400 mt-0.5">{{ $totalOverdueMonths ?? $arrears->count() }} Overdue Months</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Trapped Arrears</p>
            <h2 class="text-base font-black text-orange-600 mt-1">{{ $currencyBase }} {{ number_format($totalArrears, 2) }}</h2>
            <p class="text-[11px] font-semibold text-gray-400 mt-0.5">Combined Due: {{ $currencyBase }} {{ number_format($totalArrears + $totalPenalties, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Accumulated Unpaid Fines</p>
            <h2 class="text-base font-black text-amber-600 mt-1">{{ $currencyBase }} {{ number_format($totalPenalties, 2) }}</h2>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Partial Payments Logged</p>
            <h2 class="text-xl font-black text-blue-600 mt-1">{{ $partialPayments }} Receipts</h2>
        </div>
    </div>

    {{-- 🔥 3. INTEGRATED CUSTOM REUSABLE TABLE REGISTER SHEET --}}
    <div class="space-y-3">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h3 class="font-bold text-gray-700 text-sm">Overdue Contribution Schedules Timeline</h3>
            <form method="GET" action="{{ route('contributions.arrears') }}" class="flex gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="Search member name or phone..." class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-blue-500 w-56 font-sans">
                <button class="bg-gray-800 text-white text-xs font-bold px-4 py-1.5 rounded-lg hover:bg-black transition">Search</button>
                @if(request('search'))
                    <a href="{{ route('contributions.arrears') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold px-3 py-1.5 rounded-lg transition">Clear</a>
                @endif
            </form>
        </div>

        <x-chama-table :headers="['Chama Member Profile Details', 'Billing Period', 'Expected', 'Paid', 'Arrears Balance', 'Penalty Fine', 'Total Payable', 'Due Date', 'Status', 'Action']">
            @forelse($arrears as $item)
                @php
                    $totalRowPayable = (float) $item->balance + (float) $item->penalty;
                @endphp
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5 font-bold text-gray-900 text-xs">
                        👤 {{ $item->borrower->full_name }}
                        @if($item->borrower->contact_no)
                            <span class="block text-[10px] font-normal text-gray-400 font-mono mt-0.5">{{ $item->borrower->contact_no }}</span>
                        @endif
                    </td>
                    <td class="p-3.5">
                        <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded font-mono text-[11px] font-bold">
                            {{ \Carbon\Carbon::parse($item->period . '-01')->format('M Y') }} ({{ $item->period }})
                        </span>
                    </td>
                    <td class="p-3.5 text-xs font-semibold text-gray-600">{{ $currencyBase }} {{ number_format($item->expected_amount, 2) }}</td>
                    <td class="p-3.5 text-xs font-bold text-green-600">{{ $currencyBase }} {{ number_format($item->paid_amount, 2) }}</td>
                    <td class="p-3.5 text-xs font-black text-red-600">{{ $currencyBase }} {{ number_format($item->balance, 2) }}</td>
                    <td class="p-3.5 text-xs font-black text-amber-600">{{ $currencyBase }} {{ number_format($item->penalty, 2) }}</td>
                    <td class="p-3.5 text-xs font-black text-gray-900">{{ $currencyBase }} {{ number_format($totalRowPayable, 2) }}</td>
                    <td class="p-3.5 text-xs text-gray-400 font-mono font-bold">{{ \Carbon\Carbon::parse($item->due_date)->format('d M Y') }}</td>
                    <td class="p-3.5">
                        <span class="bg-red-50 text-red-700 border border-red-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">
                            {{ strtoupper($item->status) }}
                        </span>
                    </td>
                    <td class="p-3.5">
                        <a href="{{ route('contributions.index', ['borrower_id' => $item->borrower_id, 'period' => $item->period]) }}"
                           class="inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] px-2.5 py-1 rounded-lg shadow-xs transition">
                            Collect →
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="p-8 text-center text-gray-400 italic font-medium">Awesome! No overdue contribution arrears found inside this registry block. 🎉</td></tr>
            @endforelse
        </x-chama-table>
    </div>

</div>
@endsection

