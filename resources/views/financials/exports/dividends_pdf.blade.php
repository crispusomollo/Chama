<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>FY-{{ $log->financial_year }} Dividends Payout Audit Certificate</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => "DIVIDENDS DISTRIBUTION STATEMENT (FY-{$log->financial_year})",
        'reportSubtitle' => 'Audited Member Equity Share & Profit Payout Certificate (Log #' . $log->id . ')',
    ])

    <div style="background-color: #f8fafc; border-left: 3px solid #1e3a8a; padding: 8px 10px; font-style: italic; color: #334155; font-size: 9.5px; margin-bottom: 12px;">
        <strong>Board Resolution Minutes:</strong> "{{ $log->board_resolution_minutes }}"
    </div>

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Active Chama Beneficiary Name</th>
                <th style="text-align: right;">Shares Equity Snapshot</th>
                <th style="text-align: center;">Capital Weight Ratio</th>
                <th style="text-align: right;">Net Dividend Cash Allocated</th>
            </tr>
        </thead>
        <tbody>
            @foreach($log->allocations as $alloc)
                <tr>
                    <td style="font-weight: bold;">{{ $alloc->member ? $alloc->member->firstname . ' ' . $alloc->member->lastname : 'N/A' }}</td>
                    <td class="num c-insurance">{{ number_format($alloc->member_shares_snapshot, 2) }}</td>
                    <td style="text-align: center; font-family: monospace; font-weight: bold;">{{ $alloc->ownership_percentage }}%</td>
                    <td class="num c-shares">{{ number_format($alloc->payout_amount, 2) }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td style="text-align: right;">CONSOLIDATED RECONCILIATION TOTALS:</td>
                <td class="num c-insurance">{{ number_format($log->total_group_shares_base, 2) }}</td>
                <td style="text-align: center; font-family: monospace;">100.00%</td>
                <td class="num c-shares">{{ number_format($log->total_profit_pool, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
