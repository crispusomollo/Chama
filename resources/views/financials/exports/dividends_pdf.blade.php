<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>FY-{{ $log->financial_year }} Dividends Payout Audit Certificate</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 11px; color: #333; line-height: 1.4; }
        .header { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 18px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .summary-box { background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 12px; border-radius: 6px; width: 45%; margin-left: auto; text-align: right; margin-bottom: 20px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .data-table th { background-color: #0f172a; color: #ffffff; font-weight: bold; text-transform: uppercase; font-size: 9px; padding: 8px; text-align: left; }
        .data-table td { padding: 8px; border: 1px solid #e2e8f0; }
        .text-right { text-align: right; } .text-center { text-align: center; }
        .font-mono { font-family: monospace; font-weight: bold; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="title">Dividends Distribution Statement</div>
                <div style="font-size: 10px; color: #2563eb; font-weight: bold; margin-top: 2px;">AUDITED SYSTEM JOURNAL SUMMARY REPORT</div>
            </td>
            <td style="text-align: right; color: #64748b; font-family: monospace; font-size: 9px;">
                LOG ID: #{{ $log->id }}<br>STAMP: {{ $log->created_at->format('d M Y, H:i') }}
            </td>
        </tr>
    </table>

    <div style="font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; margin-bottom: 8px;">Committee Resolution Extraction Minutes</div>
    <div style="background-color: #f1f5f9; padding: 10px; border-radius: 4px; font-style: italic; color: #334155; font-size: 10px; margin-bottom: 15px;">
        "{{ $log->board_resolution_minutes }}"
    </div>

    <table class="summary-box">
        <tr>
            <td style="color: #64748b; font-size: 9px; font-weight: bold; text-transform: uppercase;">Gross Distributed Profit Pool:</td>
            <td class="font-mono" style="font-size: 14px; color: #16a34a; padding-left: 10px;">KES {{ number_format($log->total_profit_pool, 2) }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Active Chama Beneficiary Name</th>
                <th class="text-right">Shares Equity Snapshot</th>
                <th class="text-center">Capital Weight Ratio</th>
                <th class="text-right">Net Dividend Cash Allocated</th>
            </tr>
        </thead>
        <tbody>
            @foreach($log->allocations as $alloc)
                <tr>
                    <td style="font-weight: bold;">👤 {{ $alloc->member ? $alloc->member->firstname . ' ' . $alloc->member->lastname : 'N/A' }}</td>
                    <td class="text-right font-mono text-gray-600">KES {{ number_format($alloc->member_shares_snapshot, 2) }}</td>
                    <td class="text-center font-mono text-blue-600">{{ $alloc->ownership_percentage }}%</td>
                    <td class="text-right font-mono" style="color: #16a34a; font-size: 12px;">KES {{ number_format($alloc->payout_amount, 2) }}</td>
                </tr>
            @endforeach
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td class="text-right">CONSOLIDATED RECONCILIATION TOTALS:</td>
                <td class="text-right font-mono">KES {{ number_format($log->total_group_shares_base, 2) }}</td>
                <td class="text-center font-mono">100.00%</td>
                <td class="text-right font-mono" style="color: #1e40af; font-size: 12px;">KES {{ number_format($log->total_profit_pool, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>

