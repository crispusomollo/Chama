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
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $brandingTitle }}</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Unified Master General Ledger Extract | Generated: {{ date('d M Y H:i') }} | Base Unit: {{ $currency }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Posting Date</th>
                <th>Member Profile Details</th>
                <th>Fund Partition</th>
                <th>Description Memo Remarks</th>
                <th style="text-align: right;">Debit Outflow</th>
                <th style="text-align: right;">Credit Inflow</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $row)
                <tr>
                    <td style="font-family: monospace;">{{ $row->date }}</td>
                    <td style="font-weight: bold;">{{ $row->member_name }}</td>
                    <td style="text-transform: uppercase; font-size: 9px;">[{{ $row->pool_type }}]</td>
                    <td>{{ $row->description }}</td>
                    <td style="text-align: right; font-weight: bold; color: {{ $row->debit > 0 ? '#dc2626' : '#94a3b8' }}">{{ $row->debit > 0 ? number_format($row->debit, 2) : '0.00' }}</td>
                    <td style="text-align: right; font-weight: bold; color: {{ $row->credit > 0 ? '#16a34a' : '#94a3b8' }}">{{ $row->credit > 0 ? number_format($row->credit, 2) : '0.00' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

