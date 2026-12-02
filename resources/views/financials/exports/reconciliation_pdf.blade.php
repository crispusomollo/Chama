<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Vault & Cash Book Reconciliation Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'VAULT & CASH BOOK RECONCILIATION STATEMENT',
        'reportSubtitle' => 'Master Treasury Cash Book vs. Physical Sub-Vaults Audit Verification',
    ])

    <table class="std-table" style="margin-bottom: 18px;">
        <thead>
            <tr>
                <th style="text-align: left;">1. Cash Book Inflows & Outflows Summary</th>
                <th style="text-align: right;">Amount (KES)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Member Contributions Deposited</td><td class="num c-shares">{{ number_format($totalContributionsInVault, 2) }}</td></tr>
            <tr><td>External Board Seed Capital Injections</td><td class="num c-insurance">{{ number_format($boardSeedCapitalInjection, 2) }}</td></tr>
            <tr><td>Loan Repayments Collected (Principal + Interest + Fines)</td><td class="num c-shares">{{ number_format($totalRepaymentsCollected, 2) }}</td></tr>
            <tr class="std-totals-row"><td>Gross System Inflows Pool</td><td class="num c-shares">+ {{ number_format($grossInflowsPool, 2) }}</td></tr>
            <tr><td>Less: Net Loan Disbursements Paid Out</td><td class="num c-danger">- {{ number_format($totalLoansDisbursedOut, 2) }}</td></tr>
            <tr><td>Less: Operational Expenses Paid Out (Net of Reversals)</td><td class="num c-danger">- {{ number_format($totalExpensesPaidOut, 2) }}</td></tr>
            <tr><td>Less: Welfare Claims Paid Out</td><td class="num c-danger">- {{ number_format($totalWelfarePaidOut, 2) }}</td></tr>
            <tr class="std-totals-row"><td>Expected Cash Book Balance</td><td class="num">{{ number_format($computedSystemCashBookBase, 2) }}</td></tr>
        </tbody>
    </table>

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">2. Physical Sub-Vault Balances Breakdown</th>
                <th style="text-align: right;">Live Balance (KES)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Central Collections Vault</td><td class="num c-insurance">{{ number_format($centralVaultBalance, 2) }}</td></tr>
            <tr><td>Loan Funding Reserve Vault</td><td class="num c-shares">{{ number_format($loanReserveBalance, 2) }}</td></tr>
            <tr><td>Expenses Sub-Vault</td><td class="num c-fines">{{ number_format($expensesVaultBalance, 2) }}</td></tr>
            <tr class="std-totals-row"><td>Total Live Physical Cash Across Vaults</td><td class="num">{{ number_format($currentVaultReserveBalance, 2) }}</td></tr>
            <tr class="std-totals-row">
                <td>Reconciliation Variance Delta</td>
                <td class="num {{ $reconciliationVarianceDelta == 0 ? 'c-shares' : 'c-danger' }}">{{ number_format($reconciliationVarianceDelta, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
