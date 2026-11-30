<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; color: #1e293b; }
        .header { border-bottom: 2px solid #334155; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 18px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11px; }
        th { background-color: #f1f5f9; padding: 8px; border: 1px solid #cbd5e1; text-align: left; }
        td { padding: 8px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    @php
        $title = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA MASTER LOANS ACCOUNTABILITY DIRECTORY';
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Generated: {{ now()->format('d M Y H:i') }} | Unit: {{ $currency }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Loan Ref</th>
                <th>Borrower Profile</th>
                <th>Principal Borrowed ({{ $currency }})</th>
                <th>Interest Charged ({{ $currency }})</th>
                <th>Outstanding Balance ({{ $currency }})</th>
                <th>Lifecycle Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($loans as $loan)
                <tr>
                    <td>#LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight: bold;">{{ $loan->borrower->full_name ?? 'Unknown' }}</td>
                    <td>{{ number_format($loan->amount, 2) }}</td>
                    <td>{{ number_format($loan->interest_amount ?? 0, 2) }}</td>
                    <td style="color: #dc2626; font-weight: bold;">{{ number_format($loan->balance, 2) }}</td>
                    <td style="text-transform: uppercase; font-weight: bold;">{{ $loan->loan_status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

