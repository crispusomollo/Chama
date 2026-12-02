@include('partials.excel_letterhead', ['reportName' => 'OPERATIONAL EXPENDITURE GENERAL LEDGER', 'colspan' => 6])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Disbursement Date</th>
            <th>Expense Category Group</th>
            <th>Voucher Particulars / Description</th>
            <th>Payment Method</th>
            <th>Reference Code</th>
            <th style="text-align: right;">Net Outlay Amount</th>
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
                <td style="text-align: right; color: #dc2626; font-weight: bold;">{{ number_format($item->amount, 2) }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="5" style="text-align: right;">CUMULATIVE TOTAL OVERHEAD OUTLAYS:</td>
            <td style="text-align: right; color: #b91c1c; border-bottom: 2px double #0f172a;">{{ number_format($grossExpensesTotal, 2) }}</td>
        </tr>
    </tbody>
</table>
