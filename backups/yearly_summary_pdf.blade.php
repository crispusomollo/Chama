<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lifetime Summary Statement</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 25px; color: #1e293b; font-size: 11px; line-height: 1.4; }
        .header { border-bottom: 2px solid #334155; padding-bottom: 8px; margin-bottom: 15px; }
        .title { font-size: 16px; font-weight: bold; text-transform: uppercase; }
        .member-block { margin-bottom: 30px; page-break-inside: avoid; }
        .member-title { font-size: 12px; font-weight: bold; background-color: #f8fafc; padding: 6px; border: 1px solid #cbd5e1; margin-bottom: 10px; }
        .year-heading { font-weight: bold; font-size: 10px; color: #64748b; text-transform: uppercase; margin-top: 10px; margin-bottom: 4px; padding-left: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        th { background-color: #f1f5f9; padding: 6px; border: 1px solid #cbd5e1; text-align: left; text-transform: uppercase; font-size: 9px; color: #475569; }
        td { padding: 6px; border: 1px solid #e2e8f0; }
        .subtotal-row { font-weight: bold; background-color: #fafafa; font-style: italic; }
        .grand-total-row { font-weight: bold; background-color: #e2e8f0; font-size: 11px; border-top: 1px solid #000; }
    </style>
</head>
<body>

    {{-- REPORT GRAND LETTERHEAD TITLE HEADER BLOCK --}}
    <div class="header">
        <div class="title">{{ $brandingTitle }}</div>
        <div style="font-size: 10px; color: #64748b; margin-top: 3px;">
            Unified Lifetime Timeline Statement Matrix | Generated: {{ date('d M Y H:i') }} | Base Accounting Unit: {{ $currency }}
        </div>
    </div>

    {{-- RENDERING EACH CHAMA MEMBER INDIVIDUALLY --}}
    @foreach($reportData as $row)
        <div class="member-block">
            <div class="member-title">Member Profile Name: {{ $row->full_name }}</div>

            @foreach($row->years_data as $calendarYear => $yearBlock)
                <div class="year-heading">📅 Calendar Year: {{ $calendarYear }}</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 25%;">Contribution Period</th>
                            <th style="width: 25%;">Shares Component</th>
                            <th style="width: 25%;">Insurance Component</th>
                            <th style="width: 25%; text-align: right;">Gross Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($yearBlock['records'] as $c)
                            <tr>
                                <td style="font-family: monospace;">{{ \Carbon\Carbon::parse($c->period . '-01')->format('M Y') }}</td>
                                <td style="color: #16a34a;">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                                <td style="color: #2563eb;">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ number_format($c->amount, 2) }}</td>
                            </tr>
                        @endforeach
                        
                        {{-- 🔥 DYNAMIC SUB-TOTAL ROW PER CALENDAR YEAR --}}
                        <tr class="subtotal-row">
                            <td>YEAR {{ $calendarYear }} SUB-TOTALS:</td>
                            <td style="color: #15803d;">{{ number_format($yearBlock['shares_subtotal'], 2) }}</td>
                            <td style="color: #1d4ed8;">{{ number_format($yearBlock['insurance_subtotal'], 2) }}</td>
                            <td style="text-align: right; font-weight: black;">{{ number_format($yearBlock['gross_subtotal'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            @endforeach

            {{-- 🏛️ FINAL MEMBER LIFETIME CLOSING FOOTER LINE --}}
            <table style="margin-top: 2px;">
                <tbody>
                    <tr class="grand-total-row">
                        <td style="width: 75%; text-transform: uppercase;">LIFETIME ACCUMULATED GROSS TOTAL FOR {{ $row->full_name }}:</td>
                        <td style="width: 25%; text-align: right; font-size: 12px; font-weight: black;">
                            {{ $currency }} {{ number_format($row->grand_gross, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach

</body>
</html>

