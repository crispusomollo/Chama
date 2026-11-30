<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Member Contribution Statement</title>

    {{-- AUTOMATIC BROWSER PRINT TRIGGER ENGINE --}}
    <script>
        window.onload = function () {
            window.print();
        }
    </script>

    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            color: #1e293b;
            line-height: 1.5;
            background-color: #ffffff;
        }

        .statement-header {
            border-bottom: 2px solid #334155;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 12px;
        }

        th, td {
            border: 1px solid #cbd5e1;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #f1f5f9;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            color: #475569;
        }

        .amount-cell {
            text-align: right;
            font-family: monospace;
            font-size: 13px;
        }

        .totals-section {
            margin-top: 25px;
            float: right;
            width: 320px;
            border-top: 2px dashed #cbd5e1;
            padding-top: 10px;
            font-size: 13px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-semibold: true;
        }

        .grand-total {
            font-size: 15px;
            font-weight: bold;
            border-top: 1px solid #334155;
            margin-top: 5px;
            padding-top: 5px;
        }
    </style>
</head>

<body>

    @php
        // Fetch customized configuration master preferences from your settings table database records
        $statementBrandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA MEMBER STATEMENT';
        $reportingCurrencySymbol = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp

    {{-- 🔥 REFACTORED LETTERHEAD BLOCK: NOW FULLY SYSTEM DYNAMIC --}}
    <div class="statement-header">
        <div class="title">{{ $statementBrandingTitle }}</div>
        <p style="margin-top: 4px; color: #64748b; font-size: 11px; font-weight: bold;">
            Generated on: {{ now()->format('d M Y H:i') }} | Base Accounting Unit: {{ $reportingCurrencySymbol }}
        </p>
    </div>

    {{-- METADATA OVERVIEW --}}
    <div style="font-size: 12px; color: #334155; margin-bottom: 15px; font-weight: bold;">
        👤 Member Account: {{ $contributions->first()->borrower->full_name ?? 'Group Contributor Profile' }}
    </div>

    {{-- RECONCILED DATA MATRIX DATA SHEET --}}
    <table>
        <thead>
            <tr>
                <th>Target Period</th>
                <th>Gross Amount ({{ $reportingCurrencySymbol }})</th>
                <th style="text-align: right;">Shares Saved ({{ $reportingCurrencySymbol }})</th>
                <th style="text-align: right;">Insurance Pool ({{ $reportingCurrencySymbol }})</th>
                <th>Posting Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @php
                $statementSharesSum = 0;
                $statementInsuranceSum = 0;
            @endphp

            @foreach($contributions as $c)
                @php
                    $statementSharesSum += ($c->shares_amount ?? 0);
                    $statementInsuranceSum += ($c->insurance_amount ?? 0);
                @endphp
                <tr>
                    <td style="font-family: monospace; font-weight: bold;">{{ $c->period }}</td>
                    <td class="amount-cell" style="font-weight: bold;">{{ number_format($c->amount, 2) }}</td>
                    <td class="amount-cell" style="color: #16a34a; font-weight: bold;">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                    <td class="amount-cell" style="color: #2563eb; font-weight: bold;">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                    <td>{{ $c->contribution_date }}</td>
                    <td>
                        <span style="text-transform: uppercase; font-weight: bold; font-size: 10px;">{{ $c->status }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- RUNNING HISTORICAL SUMMARIES BOX --}}
    <div class="totals-section">
        <div class="total-row">
            <span style="color: #475569;">Total Shares Savings Pool:</span>
            <span style="font-weight: bold; color: #16a34a; font-family: monospace;">{{ $reportingCurrencySymbol }} {{ number_format($statementSharesSum, 2) }}</span>
        </div>
        <div class="total-row">
            <span style="color: #475569;">Total Insurance Pool Fund:</span>
            <span style="font-weight: bold; color: #2563eb; font-family: monospace;">{{ $reportingCurrencySymbol }} {{ number_format($statementInsuranceSum, 2) }}</span>
        </div>
        <div class="total-row grand-total">
            <span>Gross Total Collections:</span>
            <span style="color: #0f172a; font-family: monospace;">{{ $reportingCurrencySymbol }} {{ number_format($total, 2) }}</span>
        </div>
    </div>

</body>
</html>

