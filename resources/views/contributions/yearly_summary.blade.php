@extends('layouts.erp')
@section('title', 'Lifetime Ledger Directory Matrix')
@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS VIEW BANNER --}}
    <div class="bg-white p-6 rounded-xl shadow-xs border border-gray-100">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Member Lifetime Ledger Matrix Directory</h2>
                <p class="text-xs text-gray-500 mt-0.5">Horizontal accounting statements dashboard control interface.</p>
            </div>
            <div class="flex items-center gap-2 print:hidden">
                <a href="{{ route('contributions.yearly_summary.excel', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow-3xs">Export Excel</a>
                <a href="{{ route('contributions.yearly_summary.pdf', request()->query()) }}" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow-3xs">Export PDF</a>
            </div>
        </div>

        {{-- FILTER BAR CONTROLS ELEMENT RUN --}}
        <form method="GET" action="{{ url()->current() }}" class="mt-6 pt-6 border-t border-gray-100 grid grid-cols-1 md:grid-cols-4 gap-4 print:hidden">
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1.5">Search Participant Name</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Type name lookup string..." class="w-full text-xs px-3 py-2 border border-gray-200 rounded-xl focus:ring-1 focus:ring-indigo-500 focus:outline-hidden">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1.5">Filter Registration Year Target</label>
                <input type="number" name="reg_year" value="{{ $regYear }}" placeholder="e.g. 2020" min="2000" max="2030" class="w-full text-xs px-3 py-2 border border-gray-200 rounded-xl focus:ring-1 focus:ring-indigo-500 focus:outline-hidden">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-600 mb-1.5">Narrow Down Statement Metric Years</label>
                <div class="flex flex-wrap gap-2 items-center p-1.5 border border-gray-200 rounded-xl bg-gray-50/50">
                    @foreach($allAvailableYears as $yr)
                        <label class="inline-flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-md border border-gray-200 text-xs cursor-pointer select-none shadow-3xs hover:bg-gray-50">
                            <input type="checkbox" name="filter_years[]" value="{{ $yr }}" @if(in_array($yr, $filterYears ?? [])) checked @endif class="rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="font-bold text-gray-700 font-mono">{{ $yr }}</span>
                        </label>
                    @endforeach
                    <button type="submit" class="ml-auto bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xxs px-3 py-1.5 rounded-lg transition uppercase tracking-wider">Apply Filters</button>
                </div>
            </div>
        </form>
    </div>

    {{-- MAIN STATEMENTS DATA GRID LEDGER MATRIX --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">

        <table class="w-full text-left border-separate border-spacing-0 border border-gray-200 min-w-max text-xs">
            <thead>
                <tr class="bg-gray-100 text-gray-700 font-bold text-center border-b border-gray-200">
                    <th class="p-3 border-r border-b border-gray-200" style="position: sticky; left: 0px; z-index: 30; background-color: #f3f4f6; width: 42px; min-width: 42px; max-width: 42px;" rowspan="2">#</th>
                    <th class="p-3 border-r border-b border-gray-200 text-left" style="position: sticky; left: 42px; z-index: 30; background-color: #f3f4f6; white-space: nowrap; box-shadow: 2px 0 5px -2px rgba(0,0,0,0.08);" rowspan="2">Member Profile Name</th>
                    <th class="p-3 border-r border-b border-gray-200" rowspan="2">Reg. Year</th>

                    @foreach($availableYears as $year)
                        <th class="p-2 border-r border-gray-200" colspan="{{ $yearRulesMap[$year]['has_split'] ? 3 : 1 }}">{{ $year }}</th>
                    @endforeach
                    <th class="p-2 bg-indigo-900 text-black border-l border-indigo-950" colspan="3">MEMBER GRAND TOTALS</th>
                </tr>
                <tr class="bg-gray-50 text-gray-600 font-semibold text-center border-b border-gray-200">
                    @foreach($availableYears as $year)
                        @if($yearRulesMap[$year]['has_split'])
                            <th class="p-2 border-r border-gray-200 text-green-700">Shares</th>
                            <th class="p-2 border-r border-gray-200 text-blue-700">Insurance</th>
                            <th class="p-2 border-r border-gray-200 text-gray-900 font-bold">Total</th>
                        @else
                            <th class="p-2 border-r border-gray-200 text-amber-700">Total Contribution</th>
                        @endif
                    @endforeach
                    <th class="p-2 bg-indigo-50 border-l border-gray-200 text-green-700 font-bold">Total Shares</th>
                    <th class="p-2 bg-indigo-50 text-blue-700 font-bold">Total Ins.</th>
                    <th class="p-2 bg-indigo-900 text-amber-300 font-black tracking-wide border-l border-indigo-950">Lifetime Cumulative</th>
                </tr>
            </thead>
            <tbody>
                @foreach($matrixReportData as $index => $row)
                    <tr class="hover:bg-gray-50/70 border-b border-gray-100 font-medium text-center text-gray-800">
                        <td class="p-3 border-r border-b border-gray-100 text-gray-400 font-bold font-mono" style="position: sticky; left: 0px; z-index: 20; background-color: #f9fafb; width: 42px; min-width: 42px; max-width: 42px;">{{ $index + 1 }}</td>
                        <td class="p-3 border-r border-b border-gray-100 font-bold text-left text-gray-900" style="position: sticky; left: 42px; z-index: 20; background-color: #ffffff; white-space: nowrap; box-shadow: 2px 0 5px -2px rgba(0,0,0,0.08);">{{ $row->full_name }}</td>
                        <td class="p-3 border-r border-b border-gray-100 text-indigo-600 font-bold font-mono">{{ $row->reg_year ?? '—' }}</td>

                        @foreach($availableYears as $year)
                            @if($yearRulesMap[$year]['has_split'])
                                <td class="p-2 border-r border-gray-100 font-mono text-green-600">{{ number_format($row->yearly_slots[$year]->shares, 2) }}</td>
                                <td class="p-2 border-r border-gray-100 font-mono text-blue-600">{{ number_format($row->yearly_slots[$year]->insurance, 2) }}</td>
                                <td class="p-2 border-r border-gray-100 font-mono font-black text-gray-900 bg-gray-50/20">{{ number_format($row->yearly_slots[$year]->gross, 2) }}</td>
                            @else
                                <td class="p-2 border-r border-gray-100 font-mono font-black text-amber-700 bg-amber-50/10">{{ number_format($row->yearly_slots[$year]->gross, 2) }}</td>
                            @endif
                        @endforeach
                        <td class="p-2 border-l border-gray-200 bg-indigo-50/30 font-mono font-bold text-green-700">{{ number_format($row->member_shares_total, 2) }}</td>
                        <td class="p-2 bg-indigo-50/30 font-mono font-bold text-blue-700">{{ number_format($row->member_insurance_total, 2) }}</td>
                        <td class="p-2 bg-indigo-100 font-mono font-black text-indigo-900 border-l border-indigo-200">{{ number_format($row->member_gross_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-emerald-800 text-white font-bold text-center border-t-2 border-emerald-950">
                    <td class="p-3 text-center tracking-wider font-black font-sans uppercase" colspan="3">SYSTEM GRAND TOTALS</td>
                    @foreach($availableYears as $year)
                        @if($yearRulesMap[$year]['has_split'])
                            <td class="p-2 font-mono text-emerald-100 bg-emerald-900/40">{{ number_format($grandTotals['years'][$year]['shares'], 2) }}</td>
                            <td class="p-2 font-mono text-emerald-100 bg-emerald-900/40">{{ number_format($grandTotals['years'][$year]['insurance'], 2) }}</td>
                            <td class="p-2 font-mono text-white bg-emerald-950/40 font-black">{{ number_format($grandTotals['years'][$year]['gross'], 2) }}</td>
                        @else
                            <td class="p-2 font-mono text-white bg-emerald-950/40 font-black">{{ number_format($grandTotals['years'][$year]['gross'], 2) }}</td>
                        @endif
                    @endforeach
                    <td class="p-2 font-mono text-emerald-100 bg-emerald-900/60 border-l border-emerald-950">{{ number_format($grandTotals['lifetime_shares'], 2) }}</td>
                    <td class="p-2 font-mono text-emerald-100 bg-emerald-900/60">{{ number_format($grandTotals['lifetime_insurance'], 2) }}</td>
                    <td class="p-2 font-mono text-yellow-300 bg-emerald-950 font-black border-l border-emerald-900">{{ number_format($grandTotals['lifetime_gross'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    </div>

        {{-- DYNAMIC ANNUAL GRAND TOTAL RECONCILIATION BLOCKS SECTION --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach($availableYears as $year)
            <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-3xs flex flex-col justify-between">
                <div class="flex items-center justify-between border-b border-gray-100 pb-2 mb-2">
                    <span class="text-xs font-bold text-gray-400 font-mono">ANNUAL TOTAL VOLUME</span>
                    <span class="bg-indigo-100 text-indigo-800 font-black font-mono text-xxs px-2 py-0.5 rounded-md">{{ $year }}</span>
                </div>
                <div class="space-y-1.5 text-xs">
                    @if($yearRulesMap[$year]['has_split'])
                        <div class="flex justify-between text-gray-600">
                            <span>Shares Capital Sum:</span>
                            <span class="font-mono font-bold text-green-700">{{ number_format($grandTotals['years'][$year]['shares'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Insurance Capital Sum:</span>
                            <span class="font-mono font-bold text-blue-700">{{ number_format($grandTotals['years'][$year]['insurance'], 2) }}</span>
                        </div>
                        <div class="flex justify-between border-t border-gray-100 pt-1.5 font-bold text-gray-900 text-sm">
                            <span>Gross Aggregated:</span>
                            <span class="font-mono font-black text-indigo-900">{{ number_format($grandTotals['years'][$year]['gross'], 2) }}</span>
                        </div>
                    @else
                        <div class="flex flex-col justify-center py-2 text-center">
                            <span class="text-gray-400 text-xxs tracking-wider uppercase font-semibold">Flat Rate Pool (No Split Policy)</span>
                            <span class="font-mono font-black text-amber-700 text-lg mt-1">{{ number_format($grandTotals['years'][$year]['gross'], 2) }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

</div>
@endsection
