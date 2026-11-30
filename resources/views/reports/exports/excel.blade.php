<table>
    <thead>
        <tr><th colspan="2" style="font-size: 16px; font-weight: bold; text-align: center;">{{ strtoupper($brandingTitle) }}</th></tr>
        <tr><th colspan="2" style="font-size: 11px; text-align: center; color: #555;">Core Capital Positions Audit | Date: {{ date('Y-m-d H:i') }}</th></tr>
        <tr></tr>
        <tr style="background-color: #f3f4f6; font-weight: bold;">
            <th>Financial Asset Account Category</th>
            <th>Balanced Value Position ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>Total Registered Chama Membership Base</td><td>{{ $totalMembers }} Members</td></tr>
        <tr><td>Gross Cumulative Contributions Saved</td><td>{{ number_format($totalContributions, 2, '.', '') }}</td></tr>
        <tr><td>Total Disbursed Loan Principal Capital</td><td>{{ number_format($totalDisbursed, 2, '.', '') }}</td></tr>
        <tr><td>Total Installments Capital Recovered</td><td>{{ number_format($totalRecovered, 2, '.', '') }}</td></tr>
        <tr><td>Active Outstanding Portfolio Debt Risk</td><td>{{ number_format($outstandingPortfolio, 2, '.', '') }}</td></tr>
        <tr><td>Accumulated Unpaid Delinquent Fines</td><td>{{ number_format($unpaidPenalties, 2, '.', '') }}</td></tr>
    </tbody>
</table>

