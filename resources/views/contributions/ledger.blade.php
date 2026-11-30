@extends('layouts.erp')

@section('title', 'Contribution Ledger')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW (UNIFORM DESIGN LANGUAGE) --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Contribution Ledger
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Reporting, statements generation, file extraction, and audit center.
            </p>
        </div>

        <a href="{{ route('contributions.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-x1 border border-blue-300 transition shadow-xs">
            + Submit a Contribution
        </a>
    </div>

    {{-- ADVANCED FILTER MATRIX PANEL --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 p-5 space-y-4">
        
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">

            {{-- FILTER 1: SEARCH MEMBER PICKER DROPBOX --}}
            <div class="relative w-full">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Select Member</label>
                <input
                    type="text"
                    id="memberSearch"
                    placeholder="Type name to filter..."
                    class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-gray-50"
                    autocomplete="off"
                    value="{{ request('borrower_id') ? ($borrowers->find(request('borrower_id'))->full_name ?? '') : '' }}">

                <input type="hidden" name="borrower_id" id="borrower_id" value="{{ request('borrower_id') }}">

                <div id="memberResults" class="absolute z-50 bg-white border border-gray-200 rounded-lg shadow-lg w-full mt-1 hidden max-h-48 overflow-y-auto text-xs font-semibold text-gray-700">
                    <div class="px-3 py-2 text-gray-400 bg-gray-50 italic text-[11px] border-b border-gray-100">Click a name to link...</div>
                    @foreach($borrowers as $b)
                        <div class="px-3 py-2 hover:bg-blue-50 hover:text-blue-700 cursor-pointer member-option transition border-b border-gray-50 last:border-0"
                             data-id="{{ $b->id }}"
                             data-name="{{ $b->full_name }}">
                            {{ $b->full_name }}
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- FILTER 2: STATUS CATEGORY SELECTION --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Allocation Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
                    <option value="">All Ledger Statuses</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                </select>
            </div>

            {{-- FILTER 3: MONTHLY TARGET CALENDAR PERIOD --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Accounting Month</label>
                <input type="month" name="month" value="{{ request('month') }}" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
            </div>

            {{-- FILTER 4: FROM RANGE STAMP --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" name="from" value="{{ request('from') }}" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
            </div>

            {{-- FILTER 5: TO RANGE STAMP --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">To Date</label>
                <input type="date" name="to" value="{{ request('to') }}" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
            </div>

            {{-- FORM ACTION SWITCH GEAR TRIGGER BUTTONS --}}
            <div class="md:col-span-5 flex justify-between items-center gap-4 pt-2 border-t border-gray-100">
                <div class="flex gap-2">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm transition">
                        Apply Filters
                    </button>

                    <a href="{{ route('contributions.ledger') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-4 py-2 rounded-lg border text-center transition">
                        Reset Filters
                    </a>
                </div>

                {{-- GROUPED EXTRACTION BUTTON CLUSTERS (GREEN FOR EXCEL, RED FOR PDF) --}}
                <div class="flex items-center gap-1.5">
                    
                    <a href="{{ route('contributions.export.styled', request()->query()) }}" class="bg-green-700 hover:bg-green-800 text-white font-bold text-xs px-3 py-2 rounded-lg shadow-sm transition">
                        📊 Export to Excel
                    </a>

                    <a href="{{ route('contributions.export.pdf', request()->query()) }}" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-3 py-2 rounded-lg shadow-sm transition">
                        📥 Export to PDF
                    </a>
                </div>
            </div>

        </form>
    </div>

    {{-- TABLE CONTENT HOUSING SHEET --}}
    <div class="space-y-3">
        <!-- 🔥 INTEGRATED YOUR REUSABLE TABLE COMPONENT HERE -->
        <x-chama-table :headers="['Chama Member Name', 'Gross Amount', 'Shares Asset', 'Insurance Pool', 'Allotment Type', 'Ledger Status', 'Payment Date', 'Statement']">
            @forelse($contributions as $c)
                <tr class="hover:bg-gray-50/50 transition">
                    
                    {{-- MEMBER NAME --}}
                    <td class="p-3.5 font-bold text-gray-900 text-xs">
                        {{ $c->borrower->full_name }}
                    </td>

                    {{-- GROSS VOLUME --}}
                    <td class="p-3.5 text-xs font-semibold text-gray-800">
                        KES {{ number_format($c->amount, 2) }}
                    </td>

                    {{-- SHARES AMOUNT --}}
                    <td class="p-3.5 text-xs font-bold text-green-600">
                        KES {{ number_format($c->shares_amount, 2) }}
                    </td>

                    {{-- INSURANCE AMOUNT --}}
                    <td class="p-3.5 text-xs font-bold text-blue-600">
                        KES {{ number_format($c->insurance_amount, 2) }}
                    </td>

                    {{-- TYPE --}}
                    <td class="p-3.5 uppercase font-mono text-[10px] text-gray-500 tracking-wider">
                        {{ $c->type }}
                    </td>

                    {{-- STATUS FLAGS --}}
                    <td class="p-3.5">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border uppercase tracking-wide
                            {{ $c->status === 'paid' ? 'bg-green-50 text-green-700 border-green-200' : ($c->status === 'partial' ? 'bg-yellow-50 text-yellow-700 border-yellow-200' : 'bg-red-50 text-red-700 border-red-200') }}">
                            {{ $c->status }}
                        </span>
                    </td>

                    {{-- TRANSACTION DATE --}}
                    <td class="p-3.5 text-xs text-gray-400 font-medium">
                        {{ \Carbon\Carbon::parse($c->contribution_date)->format('Y-m-d') }}
                    </td>

                    {{-- STATEMENT LINKS --}}
                    <td class="p-3.5 text-right">
                        <a href="{{ route('contributions.member.statement', $c->borrower_id) }}"
                           target="_blank" class="text-blue-600 hover:underline text-xs font-bold">
                            View Statement →
                        </a>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-8 text-center text-gray-400 italic font-medium">
                        No financial contribution records found in the ledger database rows.
                    </td>
                </tr>
            @endforelse
        </x-chama-table>
    </div>

    {{-- PAGINATION INTERFACE LAYER --}}
    <div class="pt-1">
        {{ $contributions->links() }}
    </div>

</div>

{{-- MODALLING INPUT TEXT FILTER SUGGESTION BOX JAVASCRIPT ENGINE --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('memberSearch');

    const resultsBox = document.getElementById('memberResults');

    const hiddenInput = document.getElementById('borrower_id');

    const options = document.querySelectorAll('.member-option');

    searchInput.addEventListener('focus', () => {
        resultsBox.classList.remove('hidden');
    });

    searchInput.addEventListener('keyup', function () {

        let value = this.value.toLowerCase();

        options.forEach(option => {

            let text = option.dataset.name.toLowerCase();

            option.style.display =
                text.includes(value)
                ? 'block'
                : 'none';

        });

    });

    options.forEach(option => {

        option.addEventListener('click', function () {

            searchInput.value = this.dataset.name;

            hiddenInput.value = this.dataset.id;

            resultsBox.classList.add('hidden');

        });

    });

    document.addEventListener('click', function (e) {

        if (!e.target.closest('.relative')) {
            resultsBox.classList.add('hidden');
        }

    });

});

</script>


@endsection
