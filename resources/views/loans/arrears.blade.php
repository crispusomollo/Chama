@extends('layouts.erp')

@section('title', 'Arrears Management Vetting Desk')

@section('content')

{{-- PRINT WORKFLOW STYLE INTERCEPTOR HUB --}}
<style>
@media print {
    aside, nav, header, footer, button, form, select, .print\:hidden, #visible_counter {
        display: none !important;
    }
    main, .space-y-6, .bg-white, table {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        box-shadow: none !important;
        border: none !important;
    }
    body { background-color: white !important; color: black !important; }
    th:last-child, td:last-child { display: none !important; }
}
</style>

<div class="space-y-6">

    {{-- TOP ACTION UTILITY TOOLBAR STRIP ROW --}}
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <a href="/loans" 
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm border border-gray-300 transition">
            ← Back to Loans Dashboard
        </a>
        
        <!-- SIDE-BY-SIDE GROUPED EXTRACTION BUTTON CLUSTERS -->
        <div class="flex items-center gap-2">
            <!-- EXCEL SHEET DOWNLOADING ACTION ANCHOR TRIGGER (GREEN) -->
            <a href="{{ route('loans.export.arrears', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center">
                📥 Export Arrears to Excel (.CSV)
            </a>

            <!-- PDF PRINT EXPORTING ACTION TRIGGER (RED) -->
            <button onclick="window.print()" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5">
                🖨️ Export to PDF
            </button>
        </div>
    </div>

    {{-- RISK MANAGEMENT BANNER WARNING --}}
    <div class="bg-gradient-to-r from-red-600 to-rose-700 text-white rounded-xl p-5 shadow flex justify-between items-center animate-pulse">
        <div>
            <h2 class="text-base font-bold">Defaulters Risk Isolation Registry</h2>
            <p class="text-xs text-red-100 mt-0.5">Active portfolio accounts with missed repayment milestones and active fine penalties.</p>
        </div>
        <div class="text-right hidden md:block">
            <p class="text-[10px] text-red-100 uppercase font-bold tracking-wider">Default Status</p>
            <p class="text-base font-black">EXPOSURE ACTIVE</p>
        </div>
    </div>

    {{-- SUMMARY DATA METRICS MATRICES ROW --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-red-100 bg-red-50/5">
            <p class="text-[10px] font-bold text-red-500 uppercase tracking-wider">Defaulter Profiles Count</p>
            <p class="text-lg font-black text-red-700 mt-1">{{ $loans->total() }} Members</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Principal Value at Risk</p>
            <p class="text-lg font-black text-slate-800 mt-1">KES {{ number_format($totalArrearsTrapped, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Trapped Penalty Revenue</p>
            <p class="text-lg font-black text-amber-600 mt-1">KES {{ number_format($totalPenaltyTrapped, 2) }}</p>
        </div>
    </div>

    {{-- INTERACTIVE LIST SEARCH BAR LAYER --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h3 class="font-bold text-gray-700 text-sm">Delinquent Arrears Register</h3>

        <form method="GET" action="{{ route('loans.arrears') }}" class="flex gap-2 w-full md:w-auto">
            <input name="search" value="{{ request('search') }}" 
                   class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-red-500 w-full md:w-64" 
                   placeholder="Search defaulter name...">
            <button class="bg-gray-800 text-white font-bold text-xs px-4 py-1.5 rounded-lg hover:bg-black transition shadow-sm">
                Filter
            </button>
        </form>
    </div>

    {{-- STANDARDIZED REUSABLE COMPONENT TABLE INTERFACE --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Loan Account', 'Borrower Full Name', 'Trapped Principal Balance', 'Accumulated Fines', 'Final Due Date Milestone', 'Action Link']">
            @forelse($loans as $loan)
                <tr class="hover:bg-red-50/10 transition border-l-4 border-red-500 font-medium">
                    
                    {{-- ACCOUNT REF --}}
                    <td class="p-3.5 font-mono font-bold text-gray-400">
                        #LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}
                    </td>

                    {{-- MEMBER NAME --}}
                    <td class="p-3.5 font-bold text-gray-900 text-sm">
                        {{ $loan->borrower->full_name ?? 'Unknown Profile' }}
                        <div class="text-[10px] font-medium text-gray-400 mt-0.5 font-sans">Contact: {{ $loan->borrower->contact_no ?? 'N/A' }}</div>
                    </td>

                    {{-- OUTSTANDING BAL --}}
                    <td class="p-3.5 text-xs font-black text-red-600">
                        KES {{ number_format($loan->balance, 2) }}
                    </td>

                    {{-- PENALTY ACCURED --}}
                    <td class="p-3.5 text-xs font-bold text-amber-600">
                        KES {{ number_format($loan->penalty_amount ?? 0, 2) }}
                    </td>

                    {{-- MISSED DUE DATE STAMP --}}
                    <td class="p-3.5 text-xs text-red-700 font-mono font-bold">
                        ⚠️ {{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}
                    </td>

                    {{-- REPAYMENT PORTAL REDIRECTS --}}
                    <td class="p-3.5 text-right print:hidden font-bold">
                        <div class="flex justify-end gap-1.5 text-[11px]">
                            <a href="{{ route('loans.show', $loan->id) }}" class="bg-gray-50 text-gray-700 border px-2 py-1 rounded transition">View</a>
                            <a href="{{ route('repayments.create', ['loan_id' => $loan->id]) }}" class="bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700 transition shadow-xs">Collect Pay</a>
                        </div>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-8 text-center text-emerald-600 font-bold bg-emerald-50/20 py-8 border border-dashed rounded-xl border-emerald-100">
                        Fantastic! No member accounts are currently trapped inside overdue default balances! 🎉
                    </td>
                </tr>
            @endforelse
        </x-chama-table>
    </div>

    {{-- PAGINATION INTERFACE LINKS --}}
    <div class="pt-1 print:hidden">
        {{ $loans->links() }}
    </div>

</div>

{{-- CLIENT SPREADSHEET BUILD DATA BLOB GENERATION ENGINE --}}
<script>
function exportArrearsToExcel() {
    const rawData = @json($loans);
    const records = rawData.data || [];
    
    if(records.length === 0) {
        alert("No active default arrears records found on the current vetting page view to extract.");
        return;
    }

    let csvRows = [];
    // Define the CSV structure headers row text 
    csvRows.push("Loan Reference ID,Borrower Full Name,Trapped Principal Balance (KES),Accumulated Penalty Fines (KES),Missed Due Date Timeline,Phone Contact Info");

    records.forEach(item => {
        let row = [
            `"#LN-${String(item.id).padStart(5, '0')}"`,
            `"${item.borrower ? item.borrower.full_name : 'Unknown'}"`,
            item.balance,
            item.penalty_amount || 0,
            `"${item.due_date}"`,
            `"${item.borrower ? item.borrower.contact_no : 'N/A'}"`
        ];
        csvRows.push(row.join(","));
    });

    const csvContent = csvRows.join("\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement("a");

    if (downloadLink.download !== undefined) {
        const url = URL.createObjectURL(blob);
        downloadLink.setAttribute("href", url);
        downloadLink.setAttribute("download", "Chama_Defaulters_Arrears_Report_" + new Date().toISOString().slice(0,10) + ".csv");
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
}
</script>
@endsection

