<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Chama Membership Clearance Certificate</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; color: #333333; line-height: 1.5; padding: 10px; }
        .header-table { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 15px; margin-bottom: 20px; }
        .title { font-size: 18px; font-weight: bold; text-transform: uppercase; tracking: -0.5px; color: #0f172a; margin: 0; }
        .subtitle { font-size: 9px; text-transform: uppercase; color: #2563eb; font-weight: bold; margin-top: 4px; }
        .meta-text { font-family: monospace; text-align: right; color: #64748b; font-size: 10px; }
        .section-title { font-size: 10px; font-bold: true; text-transform: uppercase; color: #64748b; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-top: 20px; margin-bottom: 10px; }
        .info-table { width: 100%; margin-bottom: 15px; }
        .info-table td { padding: 5px 0; vertical-align: top; font-size: 11px; }
        .info-label { color: #64748b; font-weight: bold; width: 25%; }
        .info-value { color: #0f172a; font-weight: bold; }
        .balance-table { width: 100%; border-collapse: collapse; margin-top: 15px; margin-bottom: 20px; }
        .balance-table th { background-color: #f8fafc; color: #475569; font-weight: bold; text-transform: uppercase; font-size: 9px; padding: 8px; border: 1px solid #e2e8f0; text-align: left; }
        .balance-table td { padding: 9px 8px; border: 1px solid #e2e8f0; font-size: 11px; }
        .amount-pos { color: #16a34a; font-family: monospace; font-weight: bold; text-align: right; }
        .amount-neg { color: #dc2626; font-family: monospace; font-weight: bold; text-align: right; }
        .summary-box { background-color: #eff6ff; border: 1px solid #bfdbfe; padding: 12px; border-radius: 8px; margin-top: 20px; width: 50%; margin-left: auto; text-align: right; }
        .summary-box .label { font-size: 9px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; }
        .summary-box .value { font-size: 16px; font-weight: bold; color: #1d4ed8; font-family: monospace; margin-top: 4px; }
        .minutes-box { background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; border-radius: 6px; margin-top: 15px; font-style: italic; color: #475569; font-size: 10px; }
        .footer-table { width: 100%; margin-top: 50px; border-top: 1px dashed #cbd5e1; padding-top: 20px; }
        .sig-space { border-bottom: 1px solid #94a3b8; width: 180px; height: 40px; margin-bottom: 5px; }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td>
                <div class="title">Membership Clearance Certificate</div>
                <div class="subtitle">Official Financial Settlement Clearance Receipt</div>
            </td>
            <td class="meta-text">
                VOUCHER ID: {{ $settlement->id }}<br>
                REF: {{ $settlement->transaction_code }}<br>
                DATE: {{ \Carbon\Carbon::parse($settlement->exit_date)->format('d M Y') }}
            </td>
        </tr>
    </table>

    <div class="section-title">Participant Account Particulars</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Full Legal Name:</td>
            <td class="info-value" style="font-size: 12px;">{{ $member->firstname }} {{ $member->lastname }}</td>
            <td class="info-label">National ID / Tax PIN:</td>
            <td class="info-value" style="font-family: monospace;">{{ $member->tax_id ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="info-label">Contact Mobile:</td>
            <td class="info-value" style="font-family: monospace;">{{ $member->contact_no ?? 'N/A' }}</td>
            <td class="info-label">Enrollment Date:</td>
            <td class="info-value">{{ $member->created_at->format('d M Y') }}</td>
        </tr>
        <tr>
            <td class="info-label">Account Status:</td>
            <td class="info-value" style="color: #dc2626; text-transform: uppercase;">TERMINATED / EXITED</td>
            <td class="info-label">Disbursement Channel:</td>
            <td class="info-value">{{ $settlement->payout_channel }}</td>
        </tr>
    </table>

    <div class="section-title">Liquidation Balance Sheet Breakdown</div>
    <table class="balance-table">
        <thead>
            <tr>
                <th>Ledger Category Item Account Line</th>
                <th style="text-align: right; width: 150px;">Settled Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Accumulated Share Contributions Savings Asset Pool Balance</td>
                <td class="amount-pos">+ KES {{ number_format($settlement->total_shares_withdrawn, 2) }}</td>
            </tr>
            <tr>
                <td>Welfare Pool Insurance Premium Fraction Balance Allocation</td>
                <td class="amount-pos">+ KES {{ number_format($settlement->total_insurance_withdrawn, 2) }}</td>
            </tr>
            <tr>
                <td>Outstanding Active Loan Principal Liability Offset Clearance</td>
                <td class="amount-neg">- KES {{ number_format($settlement->outstanding_loan_offset, 2) }}</td>
            </tr>
            <tr>
                <td>Accumulated Late Penalty Fine Burden Clearance Offset</td>
                <td class="amount-neg">- KES {{ number_format($settlement->unpaid_penalties_offset, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="summary-box">
        <div class="label">Net Cash Checkout Refund Issued</div>
        <div class="value">KES {{ number_format($settlement->net_cash_refunded, 2) }}</div>
    </div>

    <div class="section-title">Official Board Resolution General Minutes Extract</div>
    <div class="minutes-box">
        "{{ $settlement->exit_reason_minutes }}"
    </div>

    <table class="footer-table">
        <tr>
            <td>
                <div class="sig-space"></div>
                <div style="font-weight: bold; color: #475569;">Authorized Signature</div>
                <div style="font-size: 9px; color: #94a3b8;">Chama Trust Operations Officer</div>
            </td>
            <td style="text-align: right; vertical-align: bottom; font-size: 9px; color: #94a3b8;">
                This certificate serves as confirmation that all ledger lines for the named member have been adjusted to zero. External auditing logs are preserved on disk.
            </td>
        </tr>
    </table>

</body>
</html>

