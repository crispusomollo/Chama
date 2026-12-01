<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Summary Report</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; color: #1e293b; line-height: 1.5; }
        .header { border-bottom: 2px solid #334155; padding-bottom: 10px; margin-bottom: 25px; }
        .title { font-size: 18px; font-weight: bold; text-transform: uppercase; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 12px; }
        th { background-color: #f1f5f9; padding: 10px; border: 1px solid #cbd5e1; text-align: left; text-transform: uppercase; font-size: 11px; color: #475569; }
        td { padding: 10px; border: 1px solid #e2e8f0; color: #334155; }
        .value-cell { font-weight: bold; text-align: right; font-family: monospace; font-size: 13px; }
    </style>
</head>
<body>

    {{-- DOCUMENT LETTERHEAD HEADER --}}
    <div class="header">
        <div class="title">{{ $brandingTitle }}</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
            Official Group Audit Position Report | Generated: {{ date('d M Y H:i') }}
        </div>
    </div>

    {{-- RECONCILED DATA POSITION RECORDS SHEET --}}
    <table>
        <thead>
            <tr>
                <th>Account Ledger Category Sector Description</th>
                <th style="text-align: right;">Balanced Value Position Status ({{ $currency }})</th>
            </tr>
        </thead>
                <tbody>
            <tr>
                <td>Total Registered Chama Membership Base</td>
                <td class="value-cell" style="color: #334155;">{{ $totalMembers }} Profiles</td>
            </tr>
            <tr>
                <td>Gross Cumulative Member Shares Savings</td>
                <td class="value-cell" style="color: #16a34a;">{{ $currency }} {{ number_format($totalSharesSavings, 2) }}</td>
            </tr>
            <tr>
                <td>Insurance / Welfare Available Net Pool Balance</td>
                <td class="value-cell" style="color: #0d9488;">{{ $currency }} {{ number_format($totalInsurancePool, 2) }}</td>
            </tr>
            <tr>
                <td>Total Disbursed Loan Principal Capital Base</td>
                <td class="value-cell" style="color: #4f46e5;">{{ $currency }} {{ number_format($totalDisbursedFunds, 2) }}</td>
            </tr>
            <tr>
                <td>Total Installments Capital Recovered (All-Time)</td>
                <td class="value-cell" style="color: #115e59;">{{ $currency }} {{ number_format($totalRecoveredFunds, 2) }}</td>
            </tr>
            <tr>
                <td>Loan Principal Recovered ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="value-cell" style="color: #0f766e;">{{ $currency }} {{ number_format($totalPrincipalRecovered ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Loan Interest Collected ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="value-cell" style="color: #059669;">{{ $currency }} {{ number_format($totalInterestCollected ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Loan Fines / Penalties Collected ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="value-cell" style="color: #d97706;">{{ $currency }} {{ number_format($totalFinesCollected ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Projected Collectible Interest from Available Loan Reserve</td>
                <td class="value-cell" style="color: #1d4ed8;">{{ $currency }} {{ number_format($projectedCollectibleInterest ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Active Outstanding Portfolio Debt Risk Liability</td>
                <td class="value-cell" style="color: #dc2626;">{{ $currency }} {{ number_format($activePortfolioRisk, 2) }}</td>
            </tr>
            <tr style="background-color: #fafafa; font-weight: bold;">
                <td>Accumulated Unpaid Delinquent Fines</td>
                <td class="value-cell" style="color: #b45309;">{{ $currency }} {{ number_format($unpaidPenalties, 2) }}</td>
            </tr>
        </tbody>

    </table>

</body>
</html>
