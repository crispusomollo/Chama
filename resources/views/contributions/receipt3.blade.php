@extends('layouts.erp')

@section('title', 'Contribution Voucher Receipt #' . $contribution->receipt_no)

@section('content')

<!-- 🖨️ PRINT SCREEN UTIL SHIELD CONTROLS -->
<style>
@media print {
    /* Hide top nav lines, sidebar menus, and management action buttons on paper */
    aside, nav, header, .no-print, button, a { display: none !important; }
    main, .p-6, .space-y-6 { padding: 0 !important; margin: 0 !important; width: 100% !important; background: transparent !important; }
    .receipt-card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; margin-top: 0 !important; }
}
</style>

<div class="space-y-6 max-w-xl mx-auto mt-4">

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex items-center justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 no-print">
        <div>
            <h2 class="text-sm font-bold text-gray-800">Transaction Receipt Viewer</h2>
            <p class="text-[11px] text-gray-400 mt-0.5">Audited cash voucher record sheet inside database records.</p>
        </div>
        
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2 rounded-xl shadow transition flex items-center gap-1.5">
                🖨️ Print Document
            </button>
            <a href="{{ route('contributions.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2 rounded-xl border border-gray-300 transition">
                ← Back to Desk
            </a>
        </div>
    </div>

    <!-- 🧾 UNIFORM ERP CORPORATE VOUCHER CONTAINER CARD -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden receipt-card animate-fadeIn">
        
        <!-- Header Branding Statement -->
        <div class="p-5 bg-slate-900 text-white text-center border-b">
            <h3 class="text-base font-black uppercase tracking-wider">CHAMA TRANSACTION VOUCHER</h3>
            <p class="text-[10px] text-slate-400 mt-0.5 uppercase tracking-widest font-medium">Official Payment Receipt Ledger Line</p>
        </div>

        <!-- Metadata Parameter Parameters Sheet Row -->
        <div class="p-5 bg-gray-50/50 border-b grid grid-cols-2 gap-4 text-xs">
            <div class="space-y-1.5">
                <div><span class="text-gray-400">Receipt Serial:</span> <strong class="font-mono text-gray-800">#{{ $contribution->receipt_no ?? $contribution->id }}</strong></div>
                <div><span class="text-gray-400">Member Name:</span> <strong class="text-slate-800">{{ $contribution->borrower->full_name }}</strong></div>
                <div><span class="text-gray-400">Member ID/Phone:</span> <span class="font-mono text-gray-600">{{ $contribution->borrower->contact_no ?? 'N/A' }}</span></div>
            </div>
            <div class="space-y-1.5 text-right">
                <div><span class="text-gray-400">Posting Date:</span> <strong class="text-gray-700">{{ \Carbon\Carbon::parse($contribution->contribution_date)->format('d M Y') }}</strong></div>
                <div><span class="text-gray-400">Accounting Period:</span> <strong class="text-gray-700 font-mono">{{ $contribution->period }}</strong></div>
                <div><span class="text-gray-400">Payment Status:</span> <span class="bg-green-100 text-green-800 border border-green-200 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase tracking-wide">COMPLETED</span></div>
            </div>
        </div>

        <!-- Split ledger breakdown fields block -->
        <div class="p-5 space-y-4">
            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Fund Allocation Breakdown Split</div>
            
            <div class="divide-y divide-gray-100 border rounded-xl overflow-hidden bg-white text-xs">
                
                <div class="p-3.5 flex justify-between items-center hover:bg-gray-50/50 transition">
                    <div>
                        <span class="font-semibold text-gray-800 block">Shares Account Capital Pool</span>
                        <span class="text-[10px] text-gray-400 mt-0.5">Member's individual savings allocation assets balance.</span>
                    </div>
                    <span class="font-bold text-gray-700 font-mono">{{ $currency }} {{ number_format($contribution->shares_amount, 2) }}</span>
                </div>

                <div class="p-3.5 flex justify-between items-center hover:bg-gray-50/50 transition">
                    <div>
                        <span class="font-semibold text-gray-800 block">Social Welfare Emergency Insurance Pool</span>
                        <span class="text-[10px] text-gray-400 mt-0.5">Community fallback fund contributions slice allocation.</span>
                    </div>
                    <span class="font-bold text-gray-700 font-mono">{{ $currency }} {{ number_format($contribution->insurance_amount, 2) }}</span>
                </div>

                <div class="p-3.5 flex justify-between items-center bg-gray-50/80">
                    <span class="font-black text-slate-900 uppercase">Gross Volume Received Total:</span>
                    <span class="font-black text-sm text-green-600 font-mono">{{ $currency }} {{ number_format($contribution->amount, 2) }}</span>
                </div>

            </div>
        </div>

        <!-- Trailing Audit Signature Notice Card -->
        <div class="p-4 bg-gray-50 border-t text-center text-[10px] text-gray-400 leading-normal space-y-2">
            <div>
                <span>Allocation Voucher Type:</span> <strong class="uppercase font-mono text-gray-600 tracking-wider">[{{ $contribution->type }}]</strong> 
                @if($contribution->transaction_code)
                    | <span>Reference Code:</span> <strong class="font-mono text-gray-700">[{{ $contribution->transaction_code }}]</strong>
                @endif
            </div>
            <div class="pt-1 border-t border-dashed border-gray-200">
                This document serves as an official confirmation of entry into the group's ledger registries [source: 2]. System Audit ID: <span class="font-mono text-gray-500 font-bold">#{{ md5($contribution->id . $contribution->created_at) }}</span>
            </div>
        </div>

    </div>

</div>

@endsection

