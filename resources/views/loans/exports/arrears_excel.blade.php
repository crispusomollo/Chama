@php
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA DEFAULTERS ARREARS REGISTRY';
    $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
@endphp

<table>
    <thead>
        <tr>
            <th colspan="6" style="font-size: 16px; font-weight: bold; text-align: center;">{{ strtoupper($brandingTitle) }}</th>
        </tr>
        <tr>
            <th colspan="6" style="font-size: 11px; text-align: center; color: #555;">Generated on: {{ now()->format('d M Y H:i') }} | Base Unit: {{ $currencyBase }}</th>
        </tr>
        <tr></tr>
        <tr style="background-color: #f3f4f6; font-weight: bold;">
            <th>Loan Account Ref</th>
            <th>Borrower Full Name</th>
            <th>Trapped Principal Balance ({{ $currencyBase }})</th>
            <th>Accumulated Fines ({{ $currencyBase }})</th>
            <th>Missed Due Date Milestone</th>
            <th>Phone Contact Info</th>
        </tr>
    </thead>
    <tbody>
        @foreach($loans as $loan)
            <tr>
                <td>#LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}</td>
                <td>{{ $loan->borrower->full_name }}</td>
                <td>{{ number_format($loan->balance, 2, '.', '') }}</td>
                <td>{{ number_format($loan->penalty_amount ?? 0, 2, '.', '') }}</td>
                <td>{{ $loan->due_date }}</td>
                <td>{{ $loan->borrower->contact_no ?? 'N/A' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

