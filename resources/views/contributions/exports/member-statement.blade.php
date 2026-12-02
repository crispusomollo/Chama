<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Individual Member Contribution Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'INDIVIDUAL MEMBER CONTRIBUTION STATEMENT',
        'reportSubtitle' => "Member: {$borrower->full_name} | Phone: {$borrower->contact_no} | Email: " . ($borrower->email ?? 'N/A'),
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: center;">Posting Date</th>
                <th style="text-align: center;">Target Period</th>
                <th style="text-align: center;">Allocation Type</th>
                <th style="text-align: right;">Shares Portion</th>
                <th style="text-align: right;">Insurance Portion</th>
                <th style="text-align: right;">Gross Total</th>
                <th style="text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $pdfSharesAccumulated = 0; $pdfInsuranceAccumulated = 0; @endphp
            @foreach($contributions as $c)
                @php $pdfSharesAccumulated += ($c->shares_amount ?? 0); $pdfInsuranceAccumulated += ($c->insurance_amount ?? 0); @endphp
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $c->contribution_date }}</td>
                    <td style="text-align: center; font-family: monospace; font-weight: bold;">{{ $c->period }}</td>
                    <td style="text-align: center; text-transform: uppercase;">{{ $c->type }}</td>
                    <td class="num c-shares">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                    <td class="num c-insurance">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                    <td class="num" style="font-weight: bold;">{{ number_format($c->amount, 2) }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold;">{{ $c->status }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="3" style="text-align: right;">MEMBER CUMULATIVE TOTALS:</td>
                <td class="num c-shares">{{ number_format($pdfSharesAccumulated, 2) }}</td>
                <td class="num c-insurance">{{ number_format($pdfInsuranceAccumulated, 2) }}</td>
                <td class="num">{{ number_format($totalAmount, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

</body>
</html>
