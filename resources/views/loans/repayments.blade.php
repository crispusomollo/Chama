@extends('layouts.erp')

@section('title', 'Loan Repayments Desk')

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
            <a href="{{ route('loans.export.repayments', request()->query()) }}" 
                class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center">
                    📥 Export History to Excel (.CSV)
            </a>


            <!-- PDF PRINT EXPORTING ACTION TRIGGER (RED) -->
            <a href="{{ route('loans.export.repayments_pdf', request()->query()) }}" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center font-sans">
                🖨️ Export to PDF
            </a>
        </div>
    </div>

    {{-- INTERACTIVE LIST SEARCH BAR LAYER --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h3 class="font-bold text-gray-700 text-sm">Loan Repayments Desk</h3>
            <p class="text-xs text-gray-400 mt-0.5">Track active scheduled installments side-by-side with historical recovery payment lines.</p>
        </div>

        <form method="GET" action="{{ route('loans.repayments') }}" class="flex gap-2 w-full md:w-auto">
            <input name="search" value="{{ request('search') }}" 
                   class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-blue-500 w-full md:w-64" 
                   placeholder="Search member name...">
            <button class="bg-gray-800 text-white font-bold text-xs px-4 py-1.5 rounded-lg hover:bg-black transition shadow-sm">
                Search
            </button>
        </form>
    </div>

        {{-- 🔥 TWO-COLUMN SIDE-BY-SIDE TABLE SPLIT GRID CONTAINER --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- LEFT SIDE: UPCOMING SCHEDULED INSTALLMENTS TABLE --}}
                {{-- LEFT SIDE: UPCOMING SCHEDULED INSTALLMENTS TABLE --}}
        <div class="space-y-3">
            <div class="px-1">
                <h3 class="font-bold text-indigo-700 text-sm">Awaiting Scheduled Installments</h3>
                <p class="text-xs text-gray-400">Active upcoming and overdue installment targets breakdown.</p>
            </div>
            
            {{-- 🔥 FIXED HEADER ROW: Removed 'Instalment Ref' Column --}}
            <x-chama-table :headers="['Borrower Profile', 'Target Amount', 'Due Milestone', 'Actions']">
                @forelse($scheduledInstallments as $schedule)
                    <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700">
                        
                        {{-- BORROWER PROFILE NAME --}}
                        <td class="p-3 font-bold text-gray-900">
                            {{ $schedule->loan->borrower->full_name ?? 'Unknown Member' }}
                        </td>
                        
                        {{-- TARGET AMOUNT REQUIRMENT --}}
                        <td class="p-3 font-bold text-slate-800">
                            KES {{ number_format($schedule->installment_amount, 2) }}
                        </td>
                        
                        {{-- DUE MILESTONE DATE --}}
                        <td class="p-3 font-semibold {{ $schedule->status === 'overdue' ? 'text-red-600 animate-pulse' : 'text-gray-500' }}">
                            {{ \Carbon\Carbon::parse($schedule->due_date)->format('d M Y') }}
                        </td>
                        
                        {{-- 🔥 FIXED ACTIONS CELL: Added inline 'Repay' shortcut right next to schedule links --}}
                        <td class="p-3 text-right">
                            <div class="flex items-center justify-end gap-3 font-bold text-[11px]">
                                <!-- Quick Payment posting Shortcut Link -->
                                <a href="{{ route('repayments.create', ['loan_id' => $schedule->loan_id, 'amount' => $schedule->installment_amount]) }}" 
                                   class="text-emerald-600 hover:underline">
                                    Repay
                                </a>

                                <!-- Calendar Schedule redirection Link -->
                                <a href="{{ route('loans.schedule_view', $schedule->loan_id) }}" 
                                   class="text-indigo-600 hover:underline">
                                    Schedule
                                </a>
                            </div>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-6 text-center text-gray-400 italic font-medium">
                            No pending scheduled installments active inside portfolio pools.
                        </td>
                    </tr>
                @endforelse
            </x-chama-table>

            <div class="pt-1 print:hidden">{{ $scheduledInstallments->links() }}</div>
        </div>


        {{-- RIGHT SIDE: LATEST REPAYMENTS RECEIVED STREAM TABLE --}}
        <div class="space-y-3">
            <div class="px-1">
                <h3 class="font-bold text-emerald-700 text-sm">Latest Repayments Received</h3>
                <p class="text-xs text-gray-400">Real-time confirmation logs of cleared collection entries.</p>
            </div>

            {{-- 🔥 UPDATED HEADER ROW: Added 'Voucher' Column --}}
            <x-chama-table :headers="['Borrower Profile', 'Recovered Amount', 'Payment Method', 'Date Processed', 'Voucher']">
                @forelse($latestRepayments as $repayment)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="p-3 font-bold text-gray-800 text-xs">
                            {{ $repayment->loan->borrower->full_name ?? 'Unknown Member' }}
                        </td>
                        <td class="p-3 text-xs font-black text-emerald-600">
                            {{ number_format($repayment->amount, 2) }}
                        </td>
                        <td class="p-3 text-xs font-semibold text-gray-500 uppercase font-mono">
                            {{ $repayment->payment_method ?? 'Cash' }}
                        </td>
                        <td class="p-3 text-xs text-gray-400 font-medium">
                            {{ \Carbon\Carbon::parse($repayment->payment_date)->format('Y-m-d') }}
                        </td>
                        {{-- 🔥 NEW: Master Receipt layout link --}}
                        <td class="p-3 text-right">
                            <a href="{{ route('repayments.master_receipt', $repayment->id) }}" 
                               class="bg-blue-50 text-blue-700 border border-blue-200 font-bold px-2 py-0.5 rounded text-[10px] uppercase shadow-inner transition">
                                Receipt
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-400 italic font-medium">No recent loan recovery repayments logged inside database streams.</td></tr>
                @endforelse
            </x-chama-table>

            <div class="pt-1 print:hidden">{{ $latestRepayments->links() }}</div>
        </div>

    </div>


{{-- CLIENT REPAYMENT SPREADSHEET BUILD DATA BLOB GENERATION ENGINE --}}
<script>
function exportRepaymentsToExcel() {
    const rawData = @json($latestRepayments);
    const records = rawData.data || [];
    
    if(records.length === 0) {
        alert("No recent repayment records found on the current ledger page view to extract.");
        return;
    }

    let csvRows = [];
    csvRows.push("Borrower Full Name,Recovered Recovery Amount (KES),Used Payment Method,Transaction Posting Date,Associated Loan ID link");

    records.forEach(item => {
        let row = [
            `"${item.loan && item.loan.borrower ? item.loan.borrower.full_name : 'Unknown'}"`,
            item.amount,
            `"${String(item.payment_method).toUpperCase()}"`,
            `"${item.payment_date}"`,
            `"#LN-${item.loan_id}"`
        ];
        csvRows.push(row.join(","));
    });

    const csvContent = csvRows.join("\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement("a");

    if (downloadLink.download !== undefined) {
        const url = URL.createObjectURL(blob);
        downloadLink.setAttribute("href", url);
        downloadLink.setAttribute("download", "Chama_Loan_Repayments_Report_" + new Date().toISOString().slice(0,10) + ".csv");
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
}
</script>
@endsection

