<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Member Statement Extract</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #1e293b;
            line-height: 1.4;
            padding: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px;
        }

        th {
            background: #f1f5f9;
            text-align: left;
            text-transform: uppercase;
            font-size: 10px;
            color: #475569;
            font-weight: bold;
        }

        .header {
            border-bottom: 2px solid #334155;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .title {
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
        }

        .value-cell {
            text-align: right;
            font-family: monospace;
            font-weight: bold;
        }

        .summary-box {
            margin-top: 20px;
            float: right;
            width: 280px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    @php
        // Fetch customized parameters from Reports Configuration Master rows
        $pdfBrandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA MEMBER STATEMENT';
        $pdfCurrencySymbol = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp

    {{-- 🔥 REFACTORED HEADER: NOW FULLY SYSTEM CONFORMING --}}
    <div class="header">
        <div class="title">{{ $pdfBrandingTitle }}</div>
        <p style="font-size: 10px; color: #64748b; margin-top: 3px; font-weight: bold;">
            Official Registry Statement Extract | Date: {{ date('d M Y H:i') }}
        </p>
    </div>

    {{-- MEMBER IDENTIFICATION CARD SUMMARY --}}
    <div style="background-color: #fafafa; border: 1px solid #e2e8f0; padding: 10px; rounded-xl: true;">
        <strong>Member Profile Name:</strong> {{ $borrower->full_name }}<br>
        <strong>Phone Contact Number:</strong> {{ $borrower->contact_no }}<br>
        <strong>Email Account Address:</strong> {{ $borrower->email ?? 'N/A' }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Posting Date</th>
                <th>Target Period</th>
                <th>Allocation Type</th>
                <th style="text-align: right;">Shares Portion ({{ $pdfCurrencySymbol }})</th>
                <th style="text-align: right;">Insurance Portion ({{ $pdfCurrencySymbol }})</th>
                <th style="text-align: right;">Gross Total ({{ $pdfCurrencySymbol }})</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @php
                $pdfSharesAccumulated = 0;
                $pdfInsuranceAccumulated = 0;
            @endphp
            @foreach($contributions as $c)
                @php
                    $pdfSharesAccumulated += ($c->shares_amount ?? 0);
                    $pdfInsuranceAccumulated += ($c->insurance_amount ?? 0);
                @endphp
                <tr>
                    <td style="font-family: monospace;">{{ $c->contribution_date }}</td>
                    <td style="font-family: monospace; font-weight: bold;">{{ $c->period }}</td>
                    <td style="text-transform: uppercase; font-size: 10px;">{{ $c->type }}</td>
                    <td class="value-cell" style="color: #16a34a;">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                    <td class="value-cell" style="color: #2563eb;">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                    <td class="value-cell" style="color: #0f172a;">{{ number_format($c->amount, 2) }}</td>
                    <td style="text-transform: uppercase; font-weight: bold; font-size: 9px;">{{ $c->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- RUNNING SUMMARY SIDE BOX --}}
    <div class="summary-box">
        <div style="display: flex; justify-content: space-between; font-size: 11px; padding: 2px 0;">
            <span style="color: #475569;">Accumulated Shares:</span>
            <span style="font-weight: bold; color: #16a34a; font-family: monospace;">{{ $pdfCurrencySymbol }} {{ number_format($pdfSharesAccumulated, 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 11px; padding: 2px 0;">
            <span style="color: #475569;">Accumulated Insurance:</span>
            <span style="font-weight: bold; color: #2563eb; font-family: monospace;">{{ $pdfCurrencySymbol }} {{ number_format($pdfInsuranceAccumulated, 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: bold; border-top: 1px solid #334155; margin-top: 4px; padding-top: 4px;">
            <span>Gross Total Pool:</span>
            <span style="font-family: monospace;">{{ $pdfCurrencySymbol }} {{ number_format($totalAmount, 2) }}</span>
        </div>
    </div>

</body>
</html>

