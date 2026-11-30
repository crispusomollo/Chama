<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welfare Voucher Receipt - #{{ $claim->id }}</title>
    <!-- Tailwind CSS CDN Integration -->
    <script src="https://tailwindcss.com"></script>
    <style>
        @media print {
            body { background: white; color: black; }
            .no-print { display: none !important; }
            .print-border { border: 2px solid #000 !important; }
        }
    </style>
</head>
<body class="bg-gray-100 font-sans p-6 text-gray-800">

    <!-- FLOATING TOP NAVIGATION CONTROLLER STRIP -->
    <div class="max-w-xl mx-auto mb-6 no-print flex justify-between items-center bg-white p-4 rounded-xl shadow border border-gray-200">
        <a href="{{ route('welfare.index') }}" class="text-xs font-semibold text-gray-600 hover:text-gray-900 flex items-center gap-1">
            ⬅️ Back to Registry
        </a>
        <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm transition">
            🖨️ Print / Save to PDF
        </button>
    </div>

    <!-- MAIN VOUCHER CONTAINER -->
    <div class="max-w-xl mx-auto bg-white p-8 rounded-xl shadow-md border border-gray-200 print-border relative overflow-hidden">
        
        <!-- WATERMARK BADGE -->
        <div class="absolute top-4 right-4 bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase font-black tracking-widest text-[11px] px-3 py-1 rounded-lg shadow-xs transform rotate-2">
            ✅ Funds Disbursed
        </div>

        <!-- LETTERHEAD BRANDING -->
        <div class="border-b-2 border-dashed border-gray-200 pb-4 text-center">
            <h1 class="text-xl font-bold tracking-tight text-gray-900">CHAMA WELFARE COOPERATIVE</h1>
            <p class="text-[11px] font-bold text-gray-400 uppercase mt-0.5">Official Disbursement Voucher & Financial Payout Receipt</p>
        </div>

        <!-- TRANSACTION SPECIFIC INFOGRAPHICS GRID -->
        <div class="grid grid-cols-2 gap-4 my-6 bg-gray-50 p-4 rounded-lg border border-gray-100 text-xs">
            <div>
                <span class="block font-bold text-gray-400 uppercase text-[9px]">Voucher Reference</span>
                <span class="font-mono font-bold text-gray-800">#CHM-WEL-{{ str_pad($claim->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div>
                <span class="block font-bold text-gray-400 uppercase text-[9px]">Disbursement Date</span>
                <span class="font-medium text-gray-800">{{ \Carbon\Carbon::parse($claim->reviewed_at)->format('M d, Y @ h:i A') }}</span>
            </div>
            <div>
                <span class="block font-bold text-gray-400 uppercase text-[9px]">Beneficiary Name</span>
                <span class="font-bold text-blue-900">{{ $claim->member->name ?? 'Unknown Member' }}</span>
            </div>
            <div>
                <span class="block font-bold text-gray-400 uppercase text-[9px]">Welfare Event Type</span>
                <span class="font-medium text-gray-800 capitalize">{{ str_replace('_', ' ', $claim->claim_type) }}</span>
            </div>
        </div>

        <!-- DESCRIPTION EXPLANATION MEMO NOTES -->
        <div class="mb-6 text-xs">
            <span class="block font-bold text-gray-400 uppercase text-[9px] mb-1">Transaction Description / Claim Notes</span>
            <div class="p-3 bg-gray-50 rounded-lg italic text-gray-600 border border-gray-100">
                "{{ $claim->description }}"
            </div>
        </div>

        <!-- LEDGER SUMMARY CASH BREAKDOWN MATRIX -->
        <div class="border-t border-b border-gray-100 py-3 text-xs space-y-2">
            <div class="flex justify-between text-gray-500">
                <span>Requested Relief Allocation Amount:</span>
                <span>KES {{ number_format($claim->amount_requested, 2) }}</span>
            </div>
            <div class="flex justify-between font-bold text-gray-900 text-sm pt-1 border-t border-dashed border-gray-100">
                <span>Net Funds Approved & Disbursed:</span>
                <span class="text-emerald-600">KES {{ number_format($claim->amount_approved, 2) }}</span>
            </div>
        </div>

        <!-- OFFICAL AUDIT SIGNATURE FOOTBLOCK ROWS -->
        <div class="grid grid-cols-2 gap-8 mt-8 pt-6 border-t-2 border-dashed border-gray-100 text-[11px]">
            <div>
                <div class="border-b border-gray-300 h-6"></div>
                <span class="block font-bold text-gray-400 uppercase text-[9px] mt-1">Beneficiary Signature</span>
            </div>
            <div>
                <div class="border-b border-gray-300 h-6 font-medium text-gray-800 text-center">
                    {{ $claim->reviewer->name ?? 'Chama Committee' }}
                </div>
                <span class="block font-bold text-gray-400 uppercase text-[9px] mt-1 text-center">Authorized By / Accountant</span>
            </div>
        </div>

        <!-- BOTTOM TERMS DISCLAIMER MARKS -->
        <div class="text-center mt-8 text-[9px] text-gray-400 italic">
            This voucher serves as a legal confirmation of asset payout deduction originating directly from the internal pool insurance reserves. Generated digitally via the system.
        </div>

    </div>

</body>
</html>

