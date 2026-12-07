<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>General Financial Summary Report</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'GENERAL FINANCIAL SUMMARY STATEMENT',
        'reportSubtitle' => $reportScopeLabel ?? 'Reconciled Group Audit Position Report',
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Account Ledger Category Sector Description</th>
                <th style="text-align: right;">Balanced Value Position ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @if(empty($isIndividual))
            <tr>
                <td>Total Registered Chama Membership Base</td>
                <td class="num">{{ $totalMembers }} Profiles</td>
            </tr>
            @endif
            <tr>
                <td>Net Cumulative Member Shares Savings</td>
                <td class="num c-shares">{{ $currency }} {{ number_format($totalSharesSavings, 2) }}</td>
            </tr>
            <tr>
                <td>Insurance / Welfare Available Net Pool Balance</td>
                <td class="num c-insurance">{{ $currency }} {{ number_format($totalInsurancePool, 2) }}</td>
            </tr>
            <tr>
                <td>Member Enrolment Registration Fees Collected (All-Time)</td>
                <td class="num c-shares">{{ $currency }} {{ number_format($totalRegistrationFeesCollected ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Late Contribution Penalties Collected ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="num c-fines">{{ $currency }} {{ number_format($totalContributionPenaltiesCollected ?? 0, 2) }}</td>
            </tr>

            <tr>
                <td>Total Disbursed Loan Principal Capital Base</td>
                <td class="num" style="color: #4f46e5; font-weight: bold;">{{ $currency }} {{ number_format($totalDisbursedFunds, 2) }}</td>
            </tr>
            <tr>
                <td>Total Installments Capital Recovered (All-Time)</td>
                <td class="num c-shares">{{ $currency }} {{ number_format($totalRecoveredFunds, 2) }}</td>
            </tr>
            <tr>
                <td>Loan Principal Recovered ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="num" style="color: #0f766e; font-weight: bold;">{{ $currency }} {{ number_format($totalPrincipalRecovered ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Loan Interest Collected ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="num c-shares">{{ $currency }} {{ number_format($totalInterestCollected ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>Loan Fines / Penalties Collected ({{ $revenuePeriodLabel ?? date('Y') }})</td>
                <td class="num c-fines">{{ $currency }} {{ number_format($totalFinesCollected ?? 0, 2) }}</td>
            </tr>
            @if(empty($isIndividual))
            <tr>
                <td>Projected Collectible Interest from Available Loan Reserve</td>
                <td class="num c-insurance">{{ $currency }} {{ number_format($projectedCollectibleInterest ?? 0, 2) }}</td>
            </tr>
            @endif
            <tr>
                <td>Active Outstanding Portfolio Debt Risk Liability</td>
                <td class="num c-danger">{{ $currency }} {{ number_format($activePortfolioRisk, 2) }}</td>
            </tr>
            <tr class="std-totals-row">
                <td>Accumulated Unpaid Delinquent Fines</td>
                <td class="num c-fines">{{ $currency }} {{ number_format($unpaidPenalties, 2) }}</td>
            </tr>
        </tbody>

    </table>

</body>
</html>
