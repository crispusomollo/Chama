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
                <th style="width: 10%;">Loan ID</th>
                <th style="width: 24%;">Borrower Full Name</th>
                <th style="width: 14%; text-align: right;">Total Paid ({{ $currency }})</th>
                <th style="width: 13%; text-align: right;">Principal</th>
                <th style="width: 12%; text-align: right;">Interest</th>
                <th style="width: 11%; text-align: right;">Fines</th>
                <th style="width: 8%;">Method</th>
                <th style="width: 8%;">Date</th>
            </tr>
        </thead>
        <tbody>
            @php $totalRecoveredSum = 0; $totalPrincipalSum = 0; $totalInterestSum = 0; $totalFinesSum = 0; @endphp
            @foreach($latestRepayments as $item)
                @php
                    $totalRecoveredSum += $item->amount;
                    $totalPrincipalSum += ($item->principal_paid ?? 0);
                    $totalInterestSum  += ($item->interest_paid ?? 0);
                    $totalFinesSum     += ($item->fines_paid ?? 0);
                @endphp
                <tr>
                    <td class="timestamp">#LN-{{ $item->loan_id }}</td>
                    <td style="font-weight: bold; color: #0f172a;">{{ $item->loan->borrower->full_name ?? 'Unknown Profile' }}</td>
                    <td class="amount">{{ $currency }} {{ number_format($item->amount, 2) }}</td>
                    <td class="amount" style="color: #0f766e;">{{ number_format($item->principal_paid ?? 0, 2) }}</td>
                    <td class="amount" style="color: #059669;">{{ number_format($item->interest_paid ?? 0, 2) }}</td>
                    <td class="amount" style="color: #d97706;">{{ number_format($item->fines_paid ?? 0, 2) }}</td>
                    <td style="text-transform: uppercase; font-weight: bold; color: #475569;">{{ $item->payment_method ?? 'Cash' }}</td>
                    <td class="timestamp">{{ \Carbon\Carbon::parse($item->payment_date)->format('Y-m-d') }}</td>
                </tr>
            @endforeach
            
            {{-- CLOSING ACCUMULATIONS SUM FOOTER ROW --}}
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="2" style="text-align: right; border-top: 2px solid #cbd5e1;">TOTALS:</td>
                <td class="amount" style="border-top: 2px solid #cbd5e1; border-bottom: 2px double #16a34a;">{{ $currency }} {{ number_format($totalRecoveredSum, 2) }}</td>
                <td class="amount" style="color: #0f766e; border-top: 2px solid #cbd5e1;">{{ number_format($totalPrincipalSum, 2) }}</td>
                <td class="amount" style="color: #059669; border-top: 2px solid #cbd5e1;">{{ number_format($totalInterestSum, 2) }}</td>
                <td class="amount" style="color: #d97706; border-top: 2px solid #cbd5e1;">{{ number_format($totalFinesSum, 2) }}</td>
                <td colspan="2" style="border-top: 2px solid #cbd5e1;"></td>
            </tr>
        </tbody>
    </table>


</body>
</html>

