@include('partials.excel_letterhead', ['reportName' => "DIVIDEND DISTRIBUTION REGISTRY (FY-{$log->financial_year})", 'colspan' => 5])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Participant Name</th>
            <th>National ID / Tax PIN</th>
            <th style="text-align: right;">Shares Savings Snapshot</th>
            <th style="text-align: center;">Capital Ownership Weight</th>
            <th style="text-align: right;">Allocated Payout Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($log->allocations as $alloc)
            <tr>
                <td>{{ $alloc->member ? $alloc->member->firstname . ' ' . $alloc->member->lastname : 'N/A' }}</td>
                <td>'{{ $alloc->member->tax_id ?? 'N/A' }}</td>
                <td style="text-align: right; color: #1d4ed8;">{{ number_format($alloc->member_shares_snapshot, 2) }}</td>
                <td style="text-align: center;">{{ $alloc->ownership_percentage }}%</td>
                <td style="text-align: right; color: #15803d; font-weight: bold;">{{ number_format($alloc->payout_amount, 2) }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="2" style="text-align: right;">GRAND TOTALS RECONCILIATION:</td>
            <td style="text-align: right; color: #1d4ed8; border-bottom: 2px double #0f172a;">{{ number_format($log->total_group_shares_base, 2) }}</td>
            <td style="text-align: center;">100.00%</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($log->total_profit_pool, 2) }}</td>
        </tr>
    </tbody>
</table>
