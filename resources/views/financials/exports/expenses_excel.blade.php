<table border="1">
    <thead>
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th colspan="6" style="font-size: 14px; text-align: center; height: 30px;">CHAMA CORPORATE OPERATIONAL EXPENDITURE GENERAL LEDGER</th>
        </tr>
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <th>Disbursement Date</th>
            <th>Expense Category Group</th>
            <th>Voucher Particulars / Description</th>
            <th>Payment Method</th>
            <th>Reference Code</th>
            <th>Net Outlay Amount (KES)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($expenses as $item)
            <tr>
                <td>{{ $item->expense_date }}</td>
                <td>{{ strtoupper(str_replace('_', ' ', $item->category)) }}</td>
                <td>{{ $item->description }}</td>
                <td>{{ strtoupper($item->payment_method) }}</td>
                <td>'{{ $item->reference_number ?? 'N/A' }}</td>
                <td style="text-align: right; color: #dc2626; font-weight: bold;">{{ $item->amount }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f8fafc; font-weight: bold;">
            <td colspan="5" style="text-align: right;">CUMULATIVE TOTAL OVERHEAD OUTLAYS:</td>
            <td style="text-align: right; color: #b91c1c; font-size: 12px;">{{ $grossExpensesTotal }}</td>
        </tr>
    </tbody>
</table>

