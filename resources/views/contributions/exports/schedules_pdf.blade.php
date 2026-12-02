<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contribution Compliance Monitoring Directory</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'CONTRIBUTION COMPLIANCE MONITORING DIRECTORY',
        'reportSubtitle' => 'Scheduled Member Obligations, Collections & Outstanding Balances',
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Member Full Name</th>
                <th style="text-align: center;">Target Period</th>
                <th style="text-align: right;">Expected Allocation</th>
                <th style="text-align: right;">Total Paid</th>
                <th style="text-align: right;">Remaining Balance</th>
                <th style="text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $sumExp = 0; $sumPaid = 0; $sumBal = 0; @endphp
            @foreach($schedules as $s)
                @php $sumExp += $s->expected_amount; $sumPaid += $s->paid_amount; $sumBal += $s->balance; @endphp
                <tr>
                    <td style="font-weight: bold;">{{ $s->borrower->full_name }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $s->period }}</td>
                    <td class="num">{{ number_format($s->expected_amount, 2) }}</td>
                    <td class="num c-shares">{{ number_format($s->paid_amount, 2) }}</td>
                    <td class="num c-danger">{{ number_format($s->balance, 2) }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold;">{{ $s->status }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="2" style="text-align: right;">COMPLIANCE TOTALS:</td>
                <td class="num">{{ number_format($sumExp, 2) }}</td>
                <td class="num c-shares">{{ number_format($sumPaid, 2) }}</td>
                <td class="num c-danger">{{ number_format($sumBal, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

</body>
</html>
