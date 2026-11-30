<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt #{{ $contribution->receipt_no }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans p-6" onload="window.print()">

    <div class="max-w-md mx-auto bg-white p-6 rounded-xl shadow border border-gray-200 mt-10">
        
        <!-- Header -->
        <div class="text-center border-b pb-4 mb-4">
            <h2 class="text-lg font-black uppercase text-gray-900">CHAMA TRANSACTION RECEIPT</h2>
            <p class="text-xs text-gray-400 mt-0.5">Official Cash Confirmation Voucher</p>
        </div>

        <!-- Receipt Metadata Grid -->
        <div class="space-y-2 text-xs border-b pb-4 mb-4">
            <div class="flex justify-between">
                <span class="text-gray-400">Receipt Number:</span>
                <span class="font-mono font-bold text-gray-900">#{{ $contribution->receipt_no }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-400">Member Name:</span>
                <span class="font-bold text-gray-800">{{ $contribution->borrower->full_name }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-400">Payment Date:</span>
                <span class="font-medium">{{ \Carbon\Carbon::parse($contribution->contribution_date)->format('d M Y') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-400">Payment Method:</span>
                <span class="font-medium uppercase">{{ $contribution->type ?? 'Monthly Deposit' }}</span>
            </div>
        </div>

        <!-- Financial Splitting Breakdown Summary Ledger -->
        <div class="bg-gray-50 p-4 rounded-xl space-y-2.5 text-xs mb-4 border">
            <div class="flex justify-between text-gray-600">
                <span>Shares Allocation Base:</span>
                <span class="font-semibold">KES {{ number_format($contribution->shares_amount ?? ($contribution->amount * 0.76), 2) }}</span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Welfare Insurance Pool:</span>
                <span class="font-semibold">KES {{ number_format($contribution->insurance_amount ?? ($contribution->amount * 0.24), 2) }}</span>
            </div>
            <div class="flex justify-between border-t pt-2 mt-2 text-base font-black text-gray-900">
                <span>TOTAL RECEIVED:</span>
                <span class="text-green-600">KES {{ number_format($contribution->amount, 2) }}</span>
            </div>
        </div>

        <!-- Footer Notification Notice -->
        <div class="text-center text-[10px] text-gray-400 leading-relaxed pt-2">
            Thank you for fulfilling your financial schedules on time.<br>
            <span class="font-semibold">System Audit Timestamp:</span> {{ now()->format('d-M-Y H:i:s') }}
            
            <div class="mt-4 no-print">
                <button onclick="window.close()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-3 py-1.5 rounded-lg border text-xs font-medium transition">
                    Close Receipt Window
                </button>
            </div>
        </div>

    </div>

</body>
</html>

