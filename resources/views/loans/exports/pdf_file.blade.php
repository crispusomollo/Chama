<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Master Loans Accountability Directory</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'MASTER LOANS ACCOUNTABILITY DIRECTORY',
        'reportSubtitle' => 'Complete Credit Book Exposure, Disbursements, Interest & Arrears Summary',
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Loan Ref</th>
                <th style="text-align: left;">Borrower Profile</th>
                <th style="text-align: right;">Principal Borrowed</th>
                <th style="text-align: right;">Net Disbursed</th>
                <th style="text-align: right;">Interest</th>
                <th style="text-align: right;">Fines</th>
                <th style="text-align: right;">Balance Owed</th>
                <th style="text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $sumPrin = 0; $sumDisb = 0; $sumInt = 0; $sumFine = 0; $sumBal = 0; @endphp
            @foreach($loans as $loan)
                @php
                    $netDisb = $loan->net_disbursed_amount ?? $loan->amount;
                    $sumPrin += $loan->amount;
                    $sumDisb += $netDisb;
                    $sumInt  += ($loan->interest_amount ?? 0);
                    $sumFine += ($loan->penalty_amount ?? 0);
                    $sumBal  += $loan->balance;
                @endphp
                <tr>
                    <td style="font-family: monospace;">#LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight: bold;">{{ $loan->borrower->full_name ?? 'Unknown' }}</td>
                    <td class="num">{{ number_format($loan->amount, 2) }}</td>
                    <td class="num c-insurance">{{ number_format($netDisb, 2) }}</td>
                    <td class="num c-shares">{{ number_format($loan->interest_amount ?? 0, 2) }}</td>
                    <td class="num c-fines">{{ number_format($loan->penalty_amount ?? 0, 2) }}</td>
                    <td class="num c-danger">{{ number_format($loan->balance, 2) }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold;">{{ $loan->loan_status }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="2" style="text-align: right;">PORTFOLIO TOTALS:</td>
                <td class="num">{{ number_format($sumPrin, 2) }}</td>
                <td class="num c-insurance">{{ number_format($sumDisb, 2) }}</td>
                <td class="num c-shares">{{ number_format($sumInt, 2) }}</td>
                <td class="num c-fines">{{ number_format($sumFine, 2) }}</td>
                <td class="num c-danger">{{ number_format($sumBal, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

</body>
</html>
