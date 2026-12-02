<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Chama Membership Clearance Certificate</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'MEMBERSHIP CLEARANCE & EXIT SETTLEMENT CERTIFICATE',
        'reportSubtitle' => "Voucher #{$settlement->id} | Ref: {$settlement->transaction_code} | Exit Date: " . \Carbon\Carbon::parse($settlement->exit_date)->format('d M Y'),
    ])

    <table class="std-table" style="margin-bottom: 14px;">
        <thead><tr><th colspan="4" style="text-align: left;">1. Participant Account Particulars</th></tr></thead>
        <tbody>
            <tr>
                <td style="font-weight: bold; width: 22%;">Full Legal Name:</td>
                <td style="width: 28%;">{{ $member->firstname }} {{ $member->lastname }}</td>
                <td style="font-weight: bold; width: 22%;">National ID / PIN:</td>
                <td style="font-family: monospace; width: 28%;">{{ $member->tax_id ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Contact Mobile:</td>
                <td style="font-family: monospace;">{{ $member->contact_no ?? 'N/A' }}</td>
                <td style="font-weight: bold;">Enrollment Date:</td>
                <td>{{ $member->created_at->format('d M Y') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Account Status:</td>
                <td class="c-danger">TERMINATED / EXITED</td>
                <td style="font-weight: bold;">Payout Channel:</td>
                <td>{{ $settlement->payout_channel }}</td>
            </tr>
        </tbody>
    </table>

    <table class="std-table" style="margin-bottom: 14px;">
        <thead>
            <tr>
                <th style="text-align: left;">2. Liquidation Balance Sheet Breakdown</th>
                <th style="text-align: right; width: 160px;">Settled Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Accumulated Share Contributions Savings Asset Pool</td><td class="num c-shares">+ {{ number_format($settlement->total_shares_withdrawn, 2) }}</td></tr>
            <tr><td>Welfare Pool Insurance Premium Fraction Allocation</td><td class="num c-insurance">+ {{ number_format($settlement->total_insurance_withdrawn, 2) }}</td></tr>
            <tr><td>Less: Outstanding Active Loan Principal Liability Offset</td><td class="num c-danger">- {{ number_format($settlement->outstanding_loan_offset, 2) }}</td></tr>
            <tr><td>Less: Accumulated Late Penalty Fine Burden Offset</td><td class="num c-fines">- {{ number_format($settlement->unpaid_penalties_offset, 2) }}</td></tr>
            <tr class="std-totals-row">
                <td style="text-align: right;">NET CASH CHECKOUT REFUND ISSUED:</td>
                <td class="num c-insurance">{{ number_format($settlement->net_cash_refunded, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div style="background: #f8fafc; border-left: 3px solid #0f172a; padding: 8px 10px; font-style: italic; font-size: 9px; margin-bottom: 30px;">
        <strong>Board Resolution Minutes:</strong> "{{ $settlement->exit_reason_minutes }}"
    </div>

    <table style="width: 100%; border-top: 1px dashed #cbd5e1; padding-top: 15px;">
        <tr>
            <td style="border: none; width: 50%;">
                <div style="border-bottom: 1px solid #94a3b8; width: 180px; height: 28px; margin-bottom: 4px;"></div>
                <strong style="font-size: 9px;">Authorized Treasurer / Admin Signature</strong>
            </td>
            <td style="border: none; width: 50%; text-align: right; font-size: 8.5px; color: #64748b;">
                All ledger lines for this member have been closed to zero.
            </td>
        </tr>
    </table>

</body>
</html>
