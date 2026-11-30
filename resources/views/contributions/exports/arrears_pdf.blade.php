<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; color: #1e293b; }
        .header { border-bottom: 2px solid #334155; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 18px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11px; }
        th { background-color: #f1f5f9; padding: 8px; border: 1px solid #cbd5e1; text-align: left; text-transform: uppercase; font-size: 10px; color: #475569; }
        td { padding: 8px; border: 1px solid #e2e8f0; }
        .risk-amount { font-weight: bold; color: #dc2626; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $brandingTitle }}</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Official Overdue Defaulters Audit | Generated: {{ date('d M Y H:i') }} | Currency Unit: {{ $currency }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Member Full Name</th>
                <th>Expected Component</th>
                <th>Total Paid Settled</th>
                <th>Outstanding Arrears Balance ({{ $currency }})</th>
                <th>Accumulated Penalties ({{ $currency }})</th>
                <th>Due Milestone Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($arrears as $item)
                <tr>
                    <td style="font-weight: bold;">{{ $item->borrower->full_name ?? 'Unknown Profile' }}</td>
                    <td>{{ number_format($item->expected_amount, 2) }}</td>
                    <td style="color: #16a34a;">{{ number_format($item->paid_amount, 2) }}</td>
                    <td class="risk-amount">{{ number_format($item->balance, 2) }}</td>
                    <td style="color: #b45309; font-weight: bold;">{{ number_format($item->penalty, 2) }}</td>
                    <td style="font-family: monospace;">{{ $item->due_date }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

