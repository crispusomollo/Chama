<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chama Loan Reserve Capital Audit Statement</title>
    <style>
        /* ========================================== */
        /* 📜 DomPDF OPTIMIZED CORPORATE CORE PRINT CSS */
        /* ========================================== */
        @page {
            margin: 35px 35px;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #1e293b;
            background-color: #ffffff;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .header-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header-meta {
            text-align: right;
            font-size: 9px;
            color: #64748b;
        }
        .meta-label {
            font-weight: bold;
            color: #475569;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            padding: 8px 6px;
            text-align: left;
            border: 1px solid #0f172a;
        }
        .data-table td {
            padding: 7px 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9px;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-mono {
            font-family: 'Courier', 'Courier New', monospace;
        }
        .font-bold {
            font-weight: bold;
        }
        .badge {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 2px 5px;
            border-radius: 3px;
        }
        .badge-injection {
            background-color: #eff6ff;
            color: #1d4ed8;
        }
        .badge-disbursement {
            background-color: #fef4ff;
            color: #a21caf;
        }
        .badge-repayment {
            background-color: #f0fdf4;
            color: #166534;
        }
        .debit-amount {
            color: #b91c1c;
        }
        .credit-amount {
            color: #15803d;
        }
        .footer-notice {
            position: fixed;
            bottom: 5px;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
    </style>
</head>
<body>

    <!-- TOP HEADER METADATA COMPANY IDENTITY TABLE -->
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">Loan Funding Reserve Account</div>
                <div style="font-size: 10px; color: #475569; margin-top: 2px; font-weight: 500;">
                    Official Corporate Compliance Audit History Statement
                </div>
            </td>
            <td class="header-meta">
                <div><span class="meta-label">Extraction Timestamp:</span> {{ date('d-M-Y H:i:s') }}</div>
                <div><span class="meta-label">Financial Denomination:</span> Sovereign Base ({{ $currency }})</div>
                <div><span class="meta-label">System Integrity State:</span> Verified production-grade asset file</div>
            </td>
        </tr>
    </table>

    <!-- THE MASTER DATA REGISTRY STATEMENT TABLE -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 14%;">Transaction Date</th>
                <th style="width: 38%;">Description Memo Details</th>
                <th style="width: 10%;">Category Type</th>
                <th style="width: 11%;">Reference Code</th>
                <th style="width: 9%; text-align: right;">Debit (-)</th>
                <th style="width: 9%; text-align: right;">Credit (+)</th>
                <th style="width: 9%; text-align: right;">Pool Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $row)
                <tr>
                    <td class="font-mono text-gray-500">
                        {{ \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i') }}
                    </td>
                    <td>
                        <div style="font-weight: 600; color: #334155;">{{ $row->description }}</div>
                        <div style="font-size: 7.5px; color: #94a3b8; margin-top: 2px;">
                            💼 Authorized Admin: <span style="font-weight: bold; color: #64748b;">{{ $row->officer_name ?? 'System Automated Service' }}</span>
                        </div>
                    </td>
                    <td class="text-center">
                        @if($row->type === 'injection')
                            <span class="badge badge-injection">Injection</span>
                        @elseif($row->type === 'disbursement')
                            <span class="badge badge-disbursement">Payout</span>
                        @else
                            <span class="badge badge-repayment">Collection</span>
                        @endif
                    </td>
                    <td class="font-mono font-bold text-center" style="color: #64748b;">
                        {{ $row->transaction_code ?? 'N/A' }}
                    </td>
                    <td class="text-right font-bold font-mono debit-amount">
                        {{ $row->debit > 0 ? number_format($row->debit, 2) : '-' }}
                    </td>
                    <td class="text-right font-bold font-mono credit-amount">
                        {{ $row->credit > 0 ? number_format($row->credit, 2) : '-' }}
                    </td>
                    <td class="text-right font-bold font-mono" style="background-color: #fafafa; color: #0f172a;">
                        {{ number_format($row->balance, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 30px; color: #94a3b8; font-style: italic;">
                        No corporate reserve entries or asset transactions recorded inside the registry rows matrix.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- COMPLIANCE FOOTER WATERMARK -->
    <div class="footer-notice">
        This document serves as an uneditable historical audit copy generated by the central ERP platform. Confidentiality parameters apply. Sheet tracking lines.
    </div>

</body>
</html>

