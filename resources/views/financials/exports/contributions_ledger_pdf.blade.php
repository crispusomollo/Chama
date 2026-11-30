<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chama Master Contributions Unified General Ledger Statement</title>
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
            color: #065f46; /* Emerald Theme Accent for Savings module documentation */
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
            background-color: #064e3b; /* Dark emerald border header row */
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            padding: 8px 6px;
            text-align: left;
            border: 1px solid #064e3b;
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
        .font-mono {
            font-family: 'Courier', 'Courier New', monospace;
        }
        .badge {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 2px 4px;
            border: 1px solid #cbd5e1;
            border-radius: 2px;
        }
        .badge-shares {
            background-color: #eff6ff;
            color: #1e40af;
            border-color: #bfdbfe;
        }
        .badge-insurance {
            background-color: #faf5ff;
            color: #6b21a8;
            border-color: #e9d5ff;
        }
        .debit-amount {
            color: #b91c1c;
        }
        .credit-amount {
            color: #047857;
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

    <!-- TOP HEADER METADATA COMPANY IDENTITY REPOSITORY -->
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">Master Contributions General Ledger</div>
                <div style="font-size: 10px; color: #475569; margin-top: 2px; font-weight: 500;">
                    Unified Consolidated Double-Entry Capital Audit Roll Statement
                </div>
            </td>
            <td class="header-meta">
                <div><span class="meta-label">Extraction Timestamp:</span> {{ date('d-M-Y H:i:s') }}</div>
                <div><span class="meta-label">Financial Denomination Base:</span> General Account ({{ $currency }})</div>
                <div><span class="meta-label">Status Context:</span> Sealed Audited Historical Record Sheet</div>
            </td>
        </tr>
    </table>

    <!-- DATA BALANCING RECORD ROWS TABLE -->
        <!-- THE REFACTORED MASTER DATA REGISTRY STATEMENT TABLE -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 14%;">Receipt No.</th>
                <th style="width: 14%;">Payment Date</th>
                <th style="width: 25%;">Chama Member Profile Name</th>
                <th style="width: 15%; text-align: center;">Voucher Category</th>
                <th style="width: 20%;">Description Memo Remarks</th>
                <th style="width: 12%; text-align: right;">Gross Cash Paid (+)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $row)
                <tr>
                    <td class="font-mono font-bold" style="color: #1d4ed8;">
                        {{ $row->receipt_no ?? 'VCH-'.str_pad($row->id, 4, '0', STR_PAD_LEFT) }}
                    </td>
                    <td class="font-mono text-gray-500">
                        {{ \Carbon\Carbon::parse($row->contribution_date)->format('Y-m-d') }}
                    </td>
                    <td style="font-weight: bold; color: #1e293b;">
                        {{ $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Chama Admin Pool' }}
                    </td>
                    <td style="text-align: center;">
                        <span class="badge badge-shares" style="text-transform: uppercase;">
                            {{ $row->type }}
                        </span>
                    </td>
                    <td style="color: #475569; font-size: 8.5px;">
                        {{ $row->notes ?? 'Official scheduled contribution deposit allocation' }}
                    </td>
                    <td class="text-right font-bold font-mono credit-amount" style="font-size: 10px;">
                        {{ $currency }} {{ number_format($row->amount, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 30px; color: #94a3b8; font-style: italic;">
                        No corporate counter cash receipt logs recorded inside the selection query criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>


    <!-- COMPLIANCE TRIAL FOOTER BRAND WATERMARK -->
    <div class="footer-notice">
        This document serves as a complete uneditable double-entry accounting summary generated by the central ERP platform. Confidentiality rules apply. Sheet Page 1 of 1 tracking lines.
    </div>

</body>
</html>

