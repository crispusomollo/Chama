@php
    // Fetch your custom administrative configurations live from the settings ledger rows
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL CONTRIBUTIONS DIRECTORY';
    $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
@endphp

<table>
    <thead>
        {{-- TITLE BRANDING HEADER BLOCK ROW --}}
        <tr>
            <th colspan="7" style="font-size: 16px; font-weight: bold; text-align: center;">
                {{ strtoupper($brandingTitle) }}
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-size: 11px; text-align: center; color: #555555;">
                System Extraction Timestamp: {{ now()->format('d M Y H:i') }} | Base Accounting Denomination: {{ $currencyBase }}
            </th>
        </tr>
        <tr><!-- Blank Spacing Row --></tr>

        {{-- STANDARDIZED COLUMNS MATRIX HEADERS --}}
        <tr style="background-color: #f3f4f6; font-weight: bold;">
            <th>Chama Member Name</th>
            <th>Gross Value ({{ $currencyBase }})</th>
            <th>Shares Allocation ({{ $currencyBase }})</th>
            <th>Insurance Pool ({{ $currencyBase }})</th>
            <th>Allocation Type</th>
            <th>Target Period</th>
            <th>Posting Date</th>
        </tr>
    </thead>
    
    <tbody>
        @php
            $sumGross = 0;
            $sumShares = 0;
            $sumInsurance = 0;
        @endphp
        
        @foreach($contributions as $c)
            @php
                $sumGross     += $c->amount;
                $sumShares    += ($c->shares_amount ?? 0);
                $sumInsurance += ($c->insurance_amount ?? 0);
            @endphp
            <tr>
                <td style="font-weight: bold;">{{ $c->borrower->full_name }}</td>
                <td>{{ number_format($c->amount, 2) }}</td>
                <td style="color: #047857;">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                <td style="color: #1d4ed8;">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                <td style="text-transform: uppercase;">{{ $c->type }}</td>
                <td style="font-family: monospace;">{{ $c->period }}</td>
                <td>{{ $c->contribution_date }}</td>
            </tr>
        @endforeach

        {{-- BLANK SEPARATOR ROW --}}
        <tr></tr>

        {{-- MATRICES TOTAL AUDIT SUMMARIES CLOSING FOOTER --}}
        <tr style="font-weight: bold; background-color: #f9fafb;">
            <td style="text-align: right;">GRAND TOTAL ACCUMULATIONS:</td>
            <td style="border-top: 1px solid #333; border-bottom: 2px double #333;">{{ number_format($sumGross, 2) }}</td>
            <td style="color: #047857; border-top: 1px solid #333; border-bottom: 2px double #333;">{{ number_format($sumShares, 2) }}</td>
            <td style="color: #1d4ed8; border-top: 1px solid #333; border-bottom: 2px double #333;">{{ number_format($sumInsurance, 2) }}</td>
            <td colspan="3"></td>
        </tr>
    </tbody>
</table>

