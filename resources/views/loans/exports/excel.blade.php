@php
    // Fetch your customized settings keys directly from the configuration tables rows
    $loanBrandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA MASTER LOANS ACCOUNTABILITY DIRECTORY';
    $loanCurrencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $fiscalStartMonth  = \App\Models\Setting::where('key', 'financial_year_start')->value('value') ?? 'Not Set';
@endphp

<table>
    <thead>
        {{-- CHAMA GRAND LETTERHEAD TITLE HEADER --}}
        <tr>
            <th colspan="7" style="font-size: 16px; font-weight: bold; text-align: center; background-color: #f8fafc;">
                {{ strtoupper($loanBrandingTitle) }}
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-size: 11px; text-align: center; color: #475569; background-color: #f8fafc;">
                Report Generated on: {{ now()->format('d M Y H:i') }} | Base Denomination: {{ $loanCurrencyBase }} | Financial Cycle: {{ $fiscalStartMonth }}
            </th>
        </tr>
        <tr><!-- Blank spacing row for spreadsheet grid breathing room --></tr>

        {{-- STANDARDIZED PORTFOLIO COLUMN HEADERS --}}
        <tr style="background-color: #e2e8f0; font-weight: bold; text-transform: uppercase; font-size: 11px;">
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Loan Account Ref</th>
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Borrower Full Name</th>
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Principal Borrowed ({{ $loanCurrencyBase }})</th>
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Interest Charged ({{ $loanCurrencyBase }})</th>
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Total Payable Value ({{ $loanCurrencyBase }})</th>
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Outstanding Balance ({{ $loanCurrencyBase }})</th>
            <th style="border: 1px solid #cbd5e1; padding: 6px;">Portfolio Account Status</th>
        </tr>
    </thead>
    
    <tbody>
        @php
            // Initialize running sums to build automated aggregates at the bottom row
            $sumPrincipal = 0;
            $sumInterest = 0;
            $sumPayable = 0;
            $sumBalance = 0;
        @endphp
        
        @forelse($loans as $loan)
            @php
                $sumPrincipal += $loan->amount;
                $sumInterest  += ($loan->interest_amount ?? 0);
                $sumPayable   += ($loan->total_payable ?? $loan->amount);
                $sumBalance   += $loan->balance;
            @endphp
            <tr style="font-size: 11px;">
                <td style="border: 1px solid #e2e8f0; font-family: monospace; text-align: center;">
                    #LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}
                </td>
                <td style="border: 1px solid #e2e8f0; font-weight: bold; color: #0f172a;">
                    {{ $loan->borrower->full_name ?? 'Unknown Member' }}
                </td>
                <td style="border: 1px solid #e2e8f0; text-align: right;">
                    {{ number_format($loan->amount, 2, '.', '') }}
                </td>
                <td style="border: 1px solid #e2e8f0; text-align: right; color: #4f46e5;">
                    {{ number_format($loan->interest_amount ?? 0, 2, '.', '') }}
                </td>
                <td style="border: 1px solid #e2e8f0; text-align: right; font-weight: bold;">
                    {{ number_format($loan->total_payable ?? $loan->amount, 2, '.', '') }}
                </td>
                <td style="border: 1px solid #e2e8f0; text-align: right; font-weight: bold; color: #dc2626;">
                    {{ number_format($loan->balance, 2, '.', '') }}
                </td>
                <td style="border: 1px solid #e2e8f0; text-align: center; font-weight: bold; uppercase: true;">
                    {{ $loan->loan_status }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align: center; color: #94a3b8; font-style: italic; padding: 20px;">
                    No active loan records or profiles found inside the system database registry.
                </td>
            </tr>
        @endforelse

        {{-- SEPARATOR ROW --}}
        <tr></tr>

        {{-- MATRICES TOTAL AUDIT SUMMARIES CLOSING FOOTER ROW --}}
        <tr style="font-weight: bold; background-color: #f1f5f9; font-size: 11px;">
            <td colspan="2" style="text-align: right; border: 1px solid #cbd5e1; padding: 6px;">
                GRAND TOTAL PORTFOLIO SUMS:
            </td>
            <td style="border: 1px solid #cbd5e1; text-align: right; border-bottom: 2px double #333;">
                {{ number_format($sumPrincipal, 2, '.', '') }}
            </td>
            <td style="border: 1px solid #cbd5e1; text-align: right; color: #4f46e5; border-bottom: 2px double #333;">
                {{ number_format($sumInterest, 2, '.', '') }}
            </td>
            <td style="border: 1px solid #cbd5e1; text-align: right; border-bottom: 2px double #333;">
                {{ number_format($sumPayable, 2, '.', '') }}
            </td>
            <td style="border: 1px solid #cbd5e1; text-align: right; color: #dc2626; border-bottom: 2px double #333;">
                {{ number_format($sumBalance, 2, '.', '') }}
            </td>
            <td style="border: 1px solid #cbd5e1; background-color: #e2e8f0;"></td>
        </tr>
    </tbody>
</table>

