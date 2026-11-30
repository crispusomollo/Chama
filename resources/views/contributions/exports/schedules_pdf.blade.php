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
        $title = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA CONTRIBUTION COMPLIANCE MONITORING DIRECTORY';
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Generated: {{ now()->format('d M Y H:i') }} | Base Accounting Unit: {{ $currency }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Member Full Name</th>
                <th>Target Period</th>
                <th>Expected Allocation ({{ $currency }})</th>
                <th>Total Paid ({{ $currency }})</th>
                <th>Remaining Balance ({{ $currency }})</th>
                <th>Compliance Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($schedules as $s)
                <tr>
                    <td style="font-weight: bold;">{{ $s->borrower->full_name }}</td>
                    <td style="font-family: monospace;">{{ $s->period }}</td>
                    <td>{{ number_format($s->expected_amount, 2) }}</td>
                    <td style="color: #16a34a; font-weight: bold;">{{ number_format($s->paid_amount, 2) }}</td>
                    <td style="color: #dc2626; font-weight: bold;">{{ number_format($s->balance, 2) }}</td>
                    <td style="text-transform: uppercase; font-weight: bold;">{{ $s->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

