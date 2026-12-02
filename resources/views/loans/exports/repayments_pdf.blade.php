<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Loan Repayments Collection Audit Log</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @php $currency = $currency ?? (\App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES'); @endphp

    @include('partials.report_letterhead', [
        'reportName'     => 'LOAN REPAYMENTS COLLECTION AUDIT LOG',
        'reportSubtitle' => 'Itemized Recovery Register (Principal, Interest & Fines Breakdown)',
        'currency'       => $currency,
    ])


    <table class="std-table">
        <thead>
            <tr>
                <th style="width: 10%; text-align: left;">Loan ID</th>
                <th style="width: 24%; text-align: left;">Borrower Full Name</th>
                <th style="width: 14%; text-align: right;">Total Paid ({{ $currency }})</th>
                <th style="width: 13%; text-align: right;">Principal</th>
                <th style="width: 12%; text-align: right;">Interest</th>
                <th style="width: 11%; text-align: right;">Fines</th>
                <th style="width: 8%; text-align: center;">Method</th>
                <th style="width: 8%; text-align: center;">Date</th>
            </tr>
        </thead>
        <tbody>
            @php $totalRecoveredSum = 0; $totalPrincipalSum = 0; $totalInterestSum = 0; $totalFinesSum = 0; @endphp
            @foreach($latestRepayments as $item)
                @php
                    $totalRecoveredSum += $item->amount;
                    $totalPrincipalSum += ($item->principal_paid ?? 0);
                    $totalInterestSum  += ($item->interest_paid ?? 0);
                    $totalFinesSum     += ($item->fines_paid ?? 0);
                @endphp
                <tr>
                    <td style="font-family: monospace; color: #475569;">#LN-{{ $item->loan_id }}</td>
                    <td style="font-weight: bold; color: #0f172a;">{{ $item->loan->borrower->full_name ?? 'Unknown Profile' }}</td>
                    <td class="num c-shares">{{ $currency }} {{ number_format($item->amount, 2) }}</td>
                    <td class="num" style="color: #0f766e; font-weight: bold;">{{ number_format($item->principal_paid ?? 0, 2) }}</td>
                    <td class="num c-shares">{{ number_format($item->interest_paid ?? 0, 2) }}</td>
                    <td class="num c-fines">{{ number_format($item->fines_paid ?? 0, 2) }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold; color: #475569;">{{ $item->payment_method ?? 'Cash' }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ \Carbon\Carbon::parse($item->payment_date)->format('Y-m-d') }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="2" style="text-align: right;">TOTALS:</td>
                <td class="num c-shares">{{ $currency }} {{ number_format($totalRecoveredSum, 2) }}</td>
                <td class="num" style="color: #0f766e;">{{ number_format($totalPrincipalSum, 2) }}</td>
                <td class="num c-shares">{{ number_format($totalInterestSum, 2) }}</td>
                <td class="num c-fines">{{ number_format($totalFinesSum, 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

</body>
</html>
