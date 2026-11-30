@extends('layouts.erp')

@section('title', 'Financial Management Audit Trail')

@section('content')

{{-- DYNAMIC LANDSCAPE PRINT WORKFLOW INTERCEPTOR HUB FOR PDF AND PAPER SAVES --}}
<style>
@media print {
    /* 1. Eliminate navigation headers and filter tools from PDF sheets completely */
    aside, nav, header, footer, button, form, .print\:hidden, .flex-wrap {
        display: none !important;
    }
    /* 2. Expand view margins to fill out horizontal A4 landscape width dimensions perfectly */
    @page { size: landscape; margin: 1.5cm; }
    main, .space-y-6, .bg-white, table {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        box-shadow: none !important;
        border: none !important;
    }
    body { background-color: white !important; color: black !important; }
}
</style>

<div class="space-y-6">

    {{-- TOP ACTION UTILITY TOOLBAR STRIP ROW (PULLS EXPORTS CLOSE TOGETHER) --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <div>
            <h2 class="font-bold text-gray-800 text-base">Security Vetting & Financial Audit Logs</h2>
            <p class="text-xs text-gray-500 mt-0.5">History tracker for approval actions, asset movements, and decline reasons.</p>
        </div>
        
        <!-- SIDE-BY-SIDE BUTTON CONTAINER (TEMPORARILY PARKED EXPORTS) -->
        <div class="flex items-center gap-2">
            {{-- 
            <!-- EXCEL EXTRACTION (GREEN) -->
            <a href="{{ route('audit.export.excel', request()->query()) }}" 
                class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center font-sans">
                    📥 Export to Excel
            </a>

            <!-- PDF PRINT RECOVERY INTERCEPTOR (RED) -->
            <a href="{{ route('audit.export.pdf_file', request()->query()) }}" 
                class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center font-sans">
                    🖨️ Export to PDF
            </a>
            --}}

            <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                 ◀ Back to Control Hub
            </a>
        </div>

    </div>

    {{-- INTERACTIVE LIST FILTERS BAR --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h3 class="font-bold text-gray-700 text-sm">System Timeline Search</h3>

        <form method="GET" class="flex gap-2 w-full md:w-auto">
            <input name="search" value="{{ request('search') }}" 
                   class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-blue-500 w-full md:w-64 font-sans" 
                   placeholder="Search memo content or operator name...">
            <button class="bg-gray-800 text-white font-bold text-xs px-4 py-1.5 rounded-lg hover:bg-black transition shadow-sm">
                Filter
            </button>
        </form>
    </div>

    {{-- STANDARDIZED REGISTER ROWS DATA SHEET (REUSABLE COMPONENT TABLE) --}}
    <div class="space-y-3">
        @php
            // Pull the custom currency symbol dynamically to replace hardcoded strings on the fly
            $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        @endphp
        
        <x-chama-table :headers="['Timestamp', 'Executing Administrator', 'Vetting Action', 'Operational Ledger Log Memo', 'IP Footprint']">
            <!-- Locate your loop block -->
                @forelse($logs as $log)
    @php
        // Bridge old template layout keys with your fresh database columns cleanly [source: 2]
        $log->action = $log->action_slug ?? null;
        $log->admin_name = $log->operator_name ?? 'System Task';
        
        // 🚀 ADD THIS LINE TO FIX LINE 144 INSTANTLY:
        $log->description = $log->description_memo ?? null;
    @endphp


                <tr class="hover:bg-gray-50/50 transition">
                    
                    {{-- TIMESTAMP --}}
                    <td class="p-3.5 text-gray-400 font-mono text-[11px] tracking-tight whitespace-nowrap">
                        {{ \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i:s') }}
                    </td>

                    {{-- RESPONSIBLE USER --}}
                    <td class="p-3.5 text-xs">
                        <div class="font-bold text-gray-900">{{ $log->admin_name ?? 'System Routine' }}</div>
                        <div class="text-gray-400 text-[10px] mt-0.5 font-mono">{{ $log->admin_email ?? 'admin@chama.test' }}</div>
                    </td>

                    {{-- EVENT STATUS BADGES --}}
                    <td class="p-3.5 whitespace-nowrap">
                        @if($log->action === 'welfare_approved')
                            <span class="px-2 py-0.5 rounded-full font-black bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase text-[9px] tracking-wider">📜 Welfare Approved</span>
                        @elseif($log->action === 'welfare_rejected')
                        <span class="px-2 py-0.5 rounded-full font-black bg-red-50 text-red-700 border border-red-200 uppercase text-[9px] tracking-wider">⚡ Welfare Rejected</span>                        
                        @elseif($log->action === 'member_created')
                        <span class="px-2 py-0.5 rounded-full font-black bg-blue-50 text-blue-700 border border-blue-200 uppercase text-[9px] tracking-wider">👤 Profile Created</span>
                        @elseif($log->action === 'member_particulars_updated')
                            <span class="px-2 py-0.5 rounded-full font-black bg-amber-50 text-amber-700 border border-amber-200 uppercase text-[9px] tracking-wider">⚙️ Profile Amended</span>
                        @elseif($log->action === 'member_profile_deleted')
                            <span class="px-2 py-0.5 rounded-full font-black bg-red-50 text-red-700 border border-red-200 uppercase text-[9px] tracking-wider">❌ Profile Deleted</span>
                        @elseif($log->action === 'reserve_capital_injected')
                            <span class="px-2 py-0.5 rounded-full font-black bg-blue-600 text-white border border-blue-700 uppercase text-[9px] tracking-wider">💸 Reserve Injected</span>
                        @elseif($log->action === 'reserve_revenue_harvested')
                            <span class="px-2 py-0.5 rounded-full font-black bg-green-50 text-green-700 border border-green-200 uppercase text-[9px] tracking-wider">💎 Revenue Harvested</span>
                        @elseif($log->action === 'loan_applied')
                            <span class="px-2 py-0.5 rounded-full font-black bg-blue-50 text-blue-700 border border-blue-200 uppercase text-[9px] tracking-wider">💰 Loan Applied</span>
                        @elseif($log->action === 'loan_approved')
                            <span class="px-2 py-0.5 rounded-full font-black bg-blue-50 text-blue-700 border border-blue-200 uppercase text-[9px] tracking-wider">🤝 Loan Approved</span>
                        @elseif($log->action === 'loan_rejected')
                            <span class="px-2 py-0.5 rounded-full font-black bg-amber-50 text-amber-700 border border-amber-200 uppercase text-[9px] tracking-wider">⚡ Loan Rejected</span>
                        @elseif($log->action === 'loan_disbursed')
                            <span class="px-2 py-0.5 rounded-full font-black bg-purple-50 text-purple-700 border border-purple-200 uppercase text-[9px] tracking-wider">🤝 Loan Disbursed</span>
                        @elseif($log->action === 'contribution_logged')
                            <span class="px-2 py-0.5 rounded-full font-black bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase text-[9px] tracking-wider">🧭 Deposit Entry</span>
                        @elseif($log->action === 'repayment_made')
                            <span class="px-2 py-0.5 rounded-full font-black bg-teal-50 text-teal-700 border border-teal-200 uppercase text-[9px] tracking-wider">🧭 Repayment Received</span>
                        @elseif($log->action === 'user_login')
                            <span class="px-2 py-0.5 rounded-full font-black bg-gray-100 text-gray-700 border border-gray-300 uppercase text-[9px] tracking-wider">🔐 Sign In</span>
                        @elseif($log->action === 'user_logout')
                            <span class="px-2 py-0.5 rounded-full font-black bg-gray-50 text-gray-400 border border-gray-200 uppercase text-[9px] tracking-wider">🔓 Sign Out</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full font-black bg-gray-50 text-gray-600 border border-gray-200 uppercase text-[9px] tracking-wider">{{ str_replace('_', ' ', $log->action) }}</span>
                        @endif
                    </td>

                    
                    {{-- DYNAMIC LOG MEMO BLOCK --}}
                    <td class="p-3.5 text-gray-600 font-sans text-xs max-w-md leading-relaxed">
                        <!-- 🔥 DYNAMIC INTERCEPTOR: Swaps KES tags with your newly saved Reports Master currency on the fly -->
                        {{ str_replace('KES', $currencyBase, $log->description) }}
                    </td>
                    
                    {{-- IP FOOTPRINT --}}
                    <td class="p-3.5 text-right text-gray-400 font-mono text-[11px]">
                        {{ $log->ip_address ?? '127.0.0.1' }}
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-8 text-center text-gray-400 italic font-medium">
                        No vetting actions or events logged in the system registry matching criteria.
                    </td>
                </tr>
            @endforelse
        </x-chama-table>
    </div>

    {{-- PAGINATION INTERFACE LINKS --}}
    @if(method_exists($logs, 'links'))
        <div class="pt-1 print:hidden">
            {{ $logs->links() }}
        </div>
    @endif

</div>
@endsection
