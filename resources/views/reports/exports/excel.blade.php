@include('partials.excel_letterhead', [
    'reportName'    => 'CORE CAPITAL POSITIONS AUDIT SUMMARY',
    'brandingTitle' => $brandingTitle ?? null,
    'currency'      => $currency ?? null,
    'colspan'       => 2,
])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Financial Asset Account Category</th>
            <th style="text-align: right;">Balanced Value Position ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>Total Registered Chama Membership Base</td><td style="text-align: right; font-weight: bold;">{{ $totalMembers }} Members</td></tr>
        <tr><td>Gross Cumulative Contributions Saved</td><td style="text-align: right; color: #15803d; font-weight: bold;">{{ number_format($totalContributions, 2, '.', '') }}</td></tr>
        <tr><td>Total Disbursed Loan Principal Capital</td><td style="text-align: right; color: #1d4ed8; font-weight: bold;">{{ number_format($totalDisbursed, 2, '.', '') }}</td></tr>
        <tr><td>Total Installments Capital Recovered</td><td style="text-align: right; color: #15803d; font-weight: bold;">{{ number_format($totalRecovered, 2, '.', '') }}</td></tr>
        <tr><td>Active Outstanding Portfolio Debt Risk</td><td style="text-align: right; color: #dc2626; font-weight: bold;">{{ number_format($outstandingPortfolio, 2, '.', '') }}</td></tr>
        <tr style="background-color: #f1f5f9; font-weight: bold;"><td>Accumulated Unpaid Delinquent Fines</td><td style="text-align: right; color: #d97706; border-bottom: 2px double #0f172a;">{{ number_format($unpaidPenalties, 2, '.', '') }}</td></tr>
    </tbody>
</table>
