<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lifetime Ledger Directory Matrix Report</title>
    <style>
        @page { margin: 20px; }
        body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; font-size: 8.5px; line-height: 1.2; color: #1f2937; margin: 0; padding: 0; }
        .header-container { width: 100%; border-bottom: 2px solid #e5e7eb; padding-bottom: 6px; margin-bottom: 10px; }
        .title { font-size: 14px; font-weight: bold; color: #111827; text-transform: uppercase; margin: 0; }
        .subtitle { font-size: 8px; color: #6b7280; margin-top: 1px; margin-bottom: 0; }
        .meta-right { text-align: right; font-size: 8px; color: #4b5563; font-weight: bold; }
        .matrix-table { width: 100%; border-collapse: collapse; margin-top: 5px; table-layout: auto; }
        .matrix-table th { background-color: #f3f4f6; color: #374151; font-weight: bold; font-size: 8px; text-align: center; padding: 4px 3px; border: 1px solid #9ca3af; }
        .matrix-table td { padding: 4px 3px; border: 1px solid #d1d5db; text-align: center; font-size: 8px; }
        .text-left { text-align: left !important; }
        .font-mono { font-family: Courier, monospace; }
        .font-bold { font-weight: bold; }
        .bg-stripe { background-color: #f9fafb; }
        .bg-total { background-color: #f3f4f6; font-weight: bold; color: #111827; }
        .bg-grand-footer td { background-color: #1e3a8a !important; color: #ffffff !important; font-weight: bold !important; border: 1px solid #1e3a8a; }
        .color-shares { color: #15803d; }
        .color-insurance { color: #1d4ed8; }
    </style>
</head>
<body>

    <table class="header-container">
        <tr>
            <td class="text-left" style="width: 70%; border: none; padding: 0;">
                <h1 class="title">{{ $brandingTitle }}</h1>
                <p class="subtitle">Continuous Reconciled Individual Matrix Register | Currency Unit Base: {{ $currency }} (Registration Fees Omitted)</p>
            </td>
            <td class="meta-right" style="width: 30%; border: none; padding: 0; vertical-align: bottom;">
                Extraction Date: {{ date('d M Y H:i') }}
            </td>
        </tr>
    </table>

    <table class="matrix-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 2.5%;">#</th>
                <th rowspan="2" class="text-left" style="width: 18%;">Member Profile Full Name</th>
                <th rowspan="2" style="width: 5%;">Anchor</th>
                @foreach($availableYears as $year)
                    <th colspan="{{ $yearRulesMap[$year]['has_split'] ? 3 : 1 }}">{{ $year }}</th>
                @endforeach
                <th colspan="3" style="background-color: #e0e7ff; color: #312e81;">MEMBER LIFETIME TOTALS</th>
            </tr>
            <tr>
                @foreach($availableYears as $year)
                    @if($yearRulesMap[$year]['has_split'])
                        <th>Shares</th> <th>Insurance</th> <th style="background-color: #e5e7eb;">Total</th>
                    @else
                        <th style="background-color: #f3f4f6;">Total Only</th>
                    @endif
                @endforeach
                <th style="background-color: #e0e7ff; color: #15803d;">Total Shares</th>
                <th style="background-color: #e0e7ff; color: #1d4ed8;">Total Ins.</th>
                <th style="background-color: #312e81; color: #ffffff;">Cumulative</th>
            </tr>
        </thead>
        <tbody>
            @foreach($matrixReportData as $index => $row)
                <tr class="{{ $index % 2 === 0 ? '' : 'bg-stripe' }}">
                    <td class="font-mono" style="color: #9ca3af;">{{ $index + 1 }}</td>
                    <td class="text-left font-bold" style="color: #111827;">{{ $row->full_name }}</td>
                    <td style="color: #9ca3af; font-weight: bold;">Ledger</td>
                    
                    @foreach($availableYears as $year)
                        @if($yearRulesMap[$year]['has_split'])
                            <td class="font-mono color-shares">{{ number_format($row->yearly_slots[$year]->shares, 2) }}</td>
                            <td class="font-mono color-insurance">{{ number_format($row->yearly_slots[$year]->insurance, 2) }}</td>
                            <td class="font-mono bg-total">{{ number_format($row->yearly_slots[$year]->gross, 2) }}</td>
                        @else
                            <td class="font-mono bg-total" style="background-color: #fafafa;">{{ number_format($row->yearly_slots[$year]->gross, 2) }}</td>
                        @endif
                    @endforeach
                    <td class="font-mono font-bold color-shares" style="background-color: #f5f7ff;">{{ number_format($row->member_shares_total, 2) }}</td>
                    <td class="font-mono font-bold color-insurance" style="background-color: #f5f7ff;">{{ number_format($row->member_insurance_total, 2) }}</td>
                    <td class="font-mono font-bold" style="background-color: #e0e7ff; color: #312e81;">{{ number_format($row->member_gross_total, 2) }}</td>
                </tr>
            @endforeach
            
            {{-- BOTTOM GRAND TOTAL ROW --}}
            <tr class="bg-grand-footer">
                <td colspan="3" style="text-align: center; font-weight: bold; letter-spacing: 1px;">SYSTEM GRAND TOTALS</td>
                @foreach($availableYears as $year)
                    @if($yearRulesMap[$year]['has_split'])
                        <td class="font-mono">{{ number_format($grandTotals['years'][$year]['shares'], 2) }}</td>
                        <td class="font-mono">{{ number_format($grandTotals['years'][$year]['insurance'], 2) }}</td>
                        <td class="font-mono" style="background-color: #172554 !important;">{{ number_format($grandTotals['years'][$year]['gross'], 2) }}</td>
                    @else
                        <td class="font-mono" style="background-color: #172554 !important;">{{ number_format($grandTotals['years'][$year]['gross'], 2) }}</td>
                    @endif
                @endforeach
                <td class="font-mono">{{ number_format($grandTotals['lifetime_shares'], 2) }}</td>
                <td class="font-mono">{{ number_format($grandTotals['lifetime_insurance'], 2) }}</td>
                <td class="font-mono" style="background-color: #172554 !important; color: #fde047 !important;">{{ number_format($grandTotals['lifetime_gross'], 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
