<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Loan Repayments History Report</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; color: #1e293b; }
        .header { border-bottom: 2px solid #334155; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 18px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11px; }
        th { background-color: #f1f5f9; padding: 8px; border: 1px solid #cbd5e1; text-align: left; text-transform: uppercase; font-size: 10px; color: #475569; }
        td { padding: 8px; border: 1px solid #e2e8f0; }
        .amount { text-align: right; font-weight: bold; color: #16a34a; }
        .timestamp { font-family: monospace; color: #64748b; }
    </style>
</head>
<body>

    @php
        // Dynamically pull your custom master setups to label headings cleanly
        $title = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LOAN REPAYMENTS ACCOUNTABILITY DESK';
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp

    {{-- REPORT LETTERHEAD TITLE BLOCK --}}
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Generated on: {{ now()->format('d M Y H:i') }} | Base Accounting Currency: {{ $currency }}</div>
    </div>

    {{-- DATA MATRIX LOGS SHEET --}}
    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Loan ID Link</th>
                <th style="width: 35%;">Borrower Full Name</th>
                <th style="width: 20%; text-align: right;">Recovered Amount ({{ $currency }})</th>
                <th style="width: 15%;">Payment Method</th>
                <th style="width: 15%;">Posting Date</th>
            </tr>
        </thead>
        <tbody>
            @php $totalRecoveredSum = 0; @endphp
            @foreach($latestRepayments as $item)
                @php $totalRecoveredSum += $item->amount; @endphp
                <tr>
                    <td class="timestamp">#LN-{{ $item->loan_id }}</td>
                    <td style="font-weight: bold; color: #0f172a;">{{ $item->loan->borrower->full_name ?? 'Unknown Profile' }}</td>
                    <td class="amount">KES {{ number_format($item->amount, 2) }}</td>
                    <td style="text-transform: uppercase; font-weight: bold; color: #475569;">{{ $item->payment_method ?? 'Cash' }}</td>
                    <td class="timestamp">{{ \Carbon\Carbon::parse($item->payment_date)->format('Y-m-d') }}</td>
                </tr>
            @endforeach
            
            {{-- CLOSING ACCUMULATIONS SUM FOOTER ROW --}}
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="2" style="text-align: right; border-top: 2px solid #cbd5e1;">GROSS RECOVERED CAPITAL PORTFOLIO TOTAL:</td>
                <td class="amount" style="border-top: 2px solid #cbd5e1; border-bottom: 2px double #16a34a; font-size: 12px;">
                    KES {{ number_format($totalRecoveredSum, 2) }}
                </td>
                <td colspan="2" style="border-top: 2px solid #cbd5e1;"></td>
            </tr>
        </tbody>
    </table>

</body>
</html>

