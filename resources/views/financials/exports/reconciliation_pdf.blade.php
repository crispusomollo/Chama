<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Vault & Cash Book Reconciliation Statement</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 25px; color: #1e293b; font-size: 12px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 20px; }
        .title { font-size: 16px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th { background: #f1f5f9; padding: 8px; border: 1px solid #cbd5e1; text-align: left; font-size: 11px; text-transform: uppercase; }
        td { padding: 8px; border: 1px solid #e2e8f0; }
        .num { text-align: right; font-family: monospace; font-weight: bold; }
        .total-row { background: #f8fafc; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Chama Vault & Cash Book Reconciliation Statement</div>
        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Generated: {{ date('d M Y H:i') }} | Auditor: {{ auth()->user()->name ?? 'Administrator' }}</div>
    </div>

    <table>
        <thead><tr><th>1. Cash Book Inflows & Outflows Summary</th><th style="text-align:right;">Amount (KES)</th></tr></thead>
        <tbody>
            <tr><td>Member Contributions Deposited</td><td class="num">{{ number_format($totalContributionsInVault, 2) }}</td></tr>
            <tr><td>External Board Seed Capital Injections</td><td class="num">{{ number_format($boardSeedCapitalInjection, 2) }}</td></tr>
            <tr><td>Loan Repayments Collected (Principal + Interest + Fines)</td><td class="num">{{ number_format($totalRepaymentsCollected, 2) }}</td></tr>
            <tr class="total-row"><td>Gross System Inflows Pool</td><td class="num">+ {{ number_format($grossInflowsPool, 2) }}</td></tr>
            <tr><td>Less: Net Loan Disbursements Paid Out</td><td class="num">- {{ number_format($totalLoansDisbursedOut, 2) }}</td></tr>
            <tr><td>Less: Operational Expenses Paid Out (Net of Reversals)</td><td class="num">- {{ number_format($totalExpensesPaidOut, 2) }}</td></tr>
            <tr><td>Less: Welfare Claims Paid Out</td><td class="num">- {{ number_format($totalWelfarePaidOut, 2) }}</td></tr>
            <tr class="total-row"><td>Expected Cash Book Balance</td><td class="num">{{ number_format($computedSystemCashBookBase, 2) }}</td></tr>
        </tbody>
    </table>

    <table>
        <thead><tr><th>2. Physical Sub-Vault Balances Breakdown</th><th style="text-align:right;">Live Balance (KES)</th></tr></thead>
        <tbody>
            <tr><td>Central Collections Vault</td><td class="num">{{ number_format($centralVaultBalance, 2) }}</td></tr>
            <tr><td>Loan Funding Reserve Vault</td><td class="num">{{ number_format($loanReserveBalance, 2) }}</td></tr>
            <tr><td>Expenses Sub-Vault</td><td class="num">{{ number_format($expensesVaultBalance, 2) }}</td></tr>
            <tr class="total-row"><td>Total Live Physical Cash Across Vaults</td><td class="num">{{ number_format($currentVaultReserveBalance, 2) }}</td></tr>
            <tr class="total-row"><td>Reconciliation Variance Delta</td><td class="num">{{ number_format($reconciliationVarianceDelta, 2) }}</td></tr>
        </tbody>
    </table>
</body>
</html>

