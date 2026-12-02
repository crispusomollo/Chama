<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Operational Expenditure General Ledger Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'OPERATIONAL EXPENDITURE GENERAL LEDGER',
        'reportSubtitle' => 'Audited Expenses Sub-Vault Outlays Register',
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="width: 12%; text-align: left;">Date</th>
                <th style="width: 15%; text-align: left;">Category</th>
                <th style="text-align: left;">Voucher Particulars / Description Details</th>
                <th style="width: 11%; text-align: center;">Channel</th>
                <th style="width: 13%; text-align: center;">Ref Code</th>
                <th style="width: 15%; text-align: right;">Net Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($expenses as $item)
                <tr>
                    <td style="font-family: monospace; color: #475569;">{{ \Carbon\Carbon::parse($item->expense_date)->format('d M Y') }}</td>
                    <td style="text-transform: uppercase; font-weight: bold; font-size: 8.5px;">{{ str_replace('_', ' ', $item->category) }}</td>
                    <td>{{ $item->description }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold;">{{ $item->payment_method }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $item->reference_number ?? '--' }}</td>
                    <td class="num c-danger">{{ number_format($item->amount, 2) }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="5" style="text-align: right;">CONSOLIDATED CUMULATIVE OUTLAYS TOTAL:</td>
                <td class="num c-danger">{{ number_format($grossExpensesTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
