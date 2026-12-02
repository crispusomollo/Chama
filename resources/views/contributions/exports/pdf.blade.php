<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>General Contributions Register</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'GENERAL CONTRIBUTIONS REGISTER',
        'reportSubtitle' => 'Itemized Shares & Insurance/Welfare Capital Collections Statement',
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Member</th>
                <th style="text-align: right;">Gross Amount</th>
                <th style="text-align: right;">Shares</th>
                <th style="text-align: right;">Insurance</th>
                <th style="text-align: center;">Type</th>
                <th style="text-align: center;">Status</th>
                <th style="text-align: center;">Date</th>
                <th style="text-align: center;">Period</th>
            </tr>
        </thead>
        <tbody>
            @php $totalSharesSum = 0; $totalInsuranceSum = 0; @endphp
            @foreach($contributions as $c)
                @php $totalSharesSum += ($c->shares_amount ?? 0); $totalInsuranceSum += ($c->insurance_amount ?? 0); @endphp
                <tr>
                    <td style="font-weight: bold;">{{ $c->borrower->full_name }}</td>
                    <td class="num" style="font-weight: bold;">{{ number_format($c->amount, 2) }}</td>
                    <td class="num c-shares">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                    <td class="num c-insurance">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                    <td style="text-align: center; text-transform: uppercase;">{{ $c->type }}</td>
                    <td style="text-align: center; text-transform: uppercase;">{{ $c->status }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $c->contribution_date }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $c->period }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td style="text-align: right;">CONSOLIDATED TOTALS:</td>
                <td class="num">{{ number_format($totalAmount, 2) }}</td>
                <td class="num c-shares">{{ number_format($totalSharesSum, 2) }}</td>
                <td class="num c-insurance">{{ number_format($totalInsuranceSum, 2) }}</td>
                <td colspan="4"></td>
            </tr>
        </tbody>
    </table>

</body>
</html>
