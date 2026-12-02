@php
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LOAN REPAYMENTS LEDGER';
    $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
@endphp

<table>
    <thead>
        <tr>
            <th colspan="5" style="font-size: 16px; font-weight: bold; text-align: center;">{{ strtoupper($brandingTitle) }}</th>
        </tr>
        <tr>
            <th colspan="5" style="font-size: 11px; text-align: center; color: #555;">Generated on: {{ now()->format('d M Y H:i') }} | Base Unit: {{ $currencyBase }}</th>
        </tr>
        <tr></tr>
                <tr style="background-color: #f3f4f6; font-weight: bold;">
            <th>Loan ID Link</th>
            <th>Borrower Full Name</th>
            <th>Total Recovered ({{ $currencyBase }})</th>
            <th>Principal ({{ $currencyBase }})</th>
            <th>Interest ({{ $currencyBase }})</th>
            <th>Fines ({{ $currencyBase }})</th>
            <th>Used Payment Method</th>
            <th>Transaction Posting Date</th>
        </tr>
    </thead>
    <tbody>
        @foreach($latestRepayments as $item)
            <tr>
                <td>#LN-{{ $item->loan_id }}</td>
                <td>{{ $item->loan->borrower->full_name ?? 'Unknown' }}</td>
                <td>{{ number_format($item->amount, 2, '.', '') }}</td>
                <td>{{ number_format($item->principal_paid ?? 0, 2, '.', '') }}</td>
                <td>{{ number_format($item->interest_paid ?? 0, 2, '.', '') }}</td>
                <td>{{ number_format($item->fines_paid ?? 0, 2, '.', '') }}</td>
                <td>{{ strtoupper($item->payment_method ?? 'CASH') }}</td>
                <td>{{ $item->payment_date }}</td>
            </tr>
        @endforeach
    </tbody>

</table>

