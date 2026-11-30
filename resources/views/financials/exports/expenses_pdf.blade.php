<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Chama Operational Expenditures General Ledger Statement</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 10px; color: #333333; line-height: 1.4; padding: 5px; }
        .header-table { width: 100%; border-bottom: 2px solid #b91c1c; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; text-transform: uppercase; tracking: -0.5px; }
        .kpi-totals { text-align: right; font-size: 11px; font-weight: bold; }
        .ledger-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .ledger-table th { background-color: #1e293b; color: #ffffff; font-weight: bold; text-transform: uppercase; font-size: 8px; padding: 6px; letter-spacing: 0.5px; text-align: left; }
        .ledger-table td { padding: 7px 6px; border: 1px solid #e2e8f0; vertical-align: top; }
        .text-right { text-align: right; } .font-mono { font-family: monospace; font-weight: bold; }
        .category-tag { font-family: monospace; text-transform: uppercase; font-size: 8px; font-weight: bold; background-color: #f1f5f9; padding: 1px 4px; border: 1px solid #cbd5e1; border-radius: 3px; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="title">Operational Expenditure Ledger</div>
                <div style="font-size: 9px; color: #b91c1c; font-weight: bold; text-transform: uppercase; margin-top: 2px;">Official Audited Capital Outlays Log Journal</div>
            </td>
            <td class="kpi-totals">
                <span style="color: #64748b; font-size: 9px; text-transform: uppercase;">Gross Overhead Extracted:</span><br>
                <span class="font-mono" style="font-size: 15px; color: #b91c1c;">KES {{ number_format($grossExpensesTotal, 2) }}</span>
            </td>
        </tr>
    </table>

    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 70px;">Date</th>
                <th style="width: 90px;">Category</th>
                <th>Voucher Particulars / Description Details</th>
                <th style="width: 80px;">Channel</th>
                <th style="width: 90px;">Reference Code</th>
                <th style="width: 100px;" class="text-right">Net Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($expenses as $item)
                <tr>
                    <td class="font-mono" style="color: #475569;">{{ \Carbon\Carbon::parse($item->expense_date)->format('d M Y') }}</td>
                    <td><span class="category-tag">{{ str_replace('_', ' ', $item->category) }}</span></td>
                    <td style="color: #1e293b; font-weight: 500;">{{ $item->description }}</td>
                    <td style="text-transform: capitalize; font-weight: bold; color: #475569;">{{ $item->payment_method }}</td>
                    <td class="font-mono" style="color: #64748b;">{{ $item->reference_number ?? '--' }}</td>
                    <td class="text-right font-mono" style="color: #b91c1c; font-size: 11px;">KES {{ number_format($item->amount, 2) }}</td>
                </tr>
            @endforeach
            <tr style="background-color: #f8fafc; font-weight: bold; font-size: 11px;">
                <td colspan="5" class="text-right" style="text-transform: uppercase; letter-spacing: 0.5px; padding: 10px;">Consolidated Cumulative Outlays Total:</td>
                <td class="text-right font-mono" style="color: #b91c1c; padding: 10px; font-size: 12px; border-top: 2px solid #1e293b;">KES {{ number_format($grossExpensesTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>

