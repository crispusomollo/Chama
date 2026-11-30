<!-- Microsoft Excel Native Data Interchange Formatting Sheet -->
<table border="1">
    <thead>
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th colspan="5" style="font-size: 14px; text-align: center; height: 30px;">CHAMA CORPORATE DIVIDEND DISTRIBUTION REGISTRY (FY-{{ $log->financial_year }})</th>
        </tr>
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <th>Participant Name</th>
            <th>National ID/Tax PIN</th>
            <th>Shares Savings Snapshot</th>
            <th>Capital Ownership Weight</th>
            <th>Allocated Payout Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($log->allocations as $alloc)
            <tr>
                <td>{{ $alloc->member ? $alloc->member->firstname . ' ' . $alloc->member->lastname : 'N/A' }}</td>
                <td>'{{ $alloc->member->tax_id ?? 'N/A' }}</td>
                <td style="text-align: right;">{{ $alloc->member_shares_snapshot }}</td>
                <td style="text-align: center;">{{ $alloc->ownership_percentage }}%</td>
                <td style="text-align: right; color: #16a34a; font-weight: bold;">{{ $alloc->payout_amount }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f8fafc; font-weight: bold;">
            <td colspan="2" style="text-align: right;">GRAND TOTALS RECONCILIATION:</td>
            <td style="text-align: right;">{{ $log->total_group_shares_base }}</td>
            <td style="text-align: center;">100.00%</td>
            <td style="text-align: right; color: #1e40af;">{{ $log->total_profit_pool }}</td>
        </tr>
    </tbody>
</table>

