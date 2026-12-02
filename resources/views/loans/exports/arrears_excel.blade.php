@include('partials.excel_letterhead', ['reportName' => 'OVERDUE LOAN ARREARS DEFAULTERS REGISTER', 'colspan' => 6])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Loan ID</th>
            <th>Borrower Full Name</th>
            <th>Contact Phone</th>
            <th style="text-align: right;">Principal Balance</th>
            <th style="text-align: right;">Accrued Fines</th>
            <th>Maturity Due Date</th>
        </tr>
    </thead>
    <tbody>
        @php $sBal = 0; $sPen = 0; @endphp
        @foreach($loans as $loan)
            @php $sBal += $loan->balance; $sPen += ($loan->penalty_amount ?? 0); @endphp
            <tr>
                <td>#LN-{{ $loan->id }}</td>
                <td style="font-weight: bold;">{{ $loan->borrower->full_name ?? 'Unknown' }}</td>
                <td>'{{ $loan->borrower->contact_no ?? 'N/A' }}</td>
                <td style="text-align: right; color: #dc2626; font-weight: bold;">{{ number_format($loan->balance, 2) }}</td>
                <td style="text-align: right; color: #d97706; font-weight: bold;">{{ number_format($loan->penalty_amount ?? 0, 2) }}</td>
                <td>{{ $loan->due_date }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="3" style="text-align: right;">ARREARS TOTALS:</td>
            <td style="text-align: right; color: #dc2626; border-bottom: 2px double #0f172a;">{{ number_format($sBal, 2) }}</td>
            <td style="text-align: right; color: #d97706; border-bottom: 2px double #0f172a;">{{ number_format($sPen, 2) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>
