<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contribution Arrears Audit Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'CONTRIBUTION ARREARS & DEFAULTERS AUDIT',
        'reportSubtitle' => 'Official Overdue Contribution Schedules & Penalty Register',
        'currency'       => $currency,
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Member Full Name</th>
                <th style="text-align: right;">Expected ({{ $currency }})</th>
                <th style="text-align: right;">Paid Settled ({{ $currency }})</th>
                <th style="text-align: right;">Arrears Balance ({{ $currency }})</th>
                <th style="text-align: right;">Penalties ({{ $currency }})</th>
                <th style="text-align: center;">Due Date</th>
            </tr>
        </thead>
        <tbody>
            @php $sumExp = 0; $sumPaid = 0; $sumBal = 0; $sumPen = 0; @endphp
            @foreach($arrears as $item)
                @php $sumExp += $item->expected_amount; $sumPaid += $item->paid_amount; $sumBal += $item->balance; $sumPen += $item->penalty; @endphp
                <tr>
                    <td style="font-weight: bold;">{{ $item->borrower->full_name ?? 'Unknown Profile' }}</td>
                    <td class="num">{{ number_format($item->expected_amount, 2) }}</td>
                    <td class="num c-shares">{{ number_format($item->paid_amount, 2) }}</td>
                    <td class="num c-danger">{{ number_format($item->balance, 2) }}</td>
                    <td class="num c-fines">{{ number_format($item->penalty, 2) }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $item->due_date }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td style="text-align: right;">ARREARS TOTALS:</td>
                <td class="num">{{ number_format($sumExp, 2) }}</td>
                <td class="num c-shares">{{ number_format($sumPaid, 2) }}</td>
                <td class="num c-danger">{{ number_format($sumBal, 2) }}</td>
                <td class="num c-fines">{{ number_format($sumPen, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

</body>
</html>
