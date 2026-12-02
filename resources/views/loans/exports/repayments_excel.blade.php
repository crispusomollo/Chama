@include('partials.excel_letterhead', ['reportName' => 'LOAN REPAYMENTS COLLECTION AUDIT LOG', 'colspan' => 8])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Loan ID</th>
            <th>Borrower Full Name</th>
            <th style="text-align: right;">Total Recovered</th>
            <th style="text-align: right;">Principal</th>
            <th style="text-align: right;">Interest</th>
            <th style="text-align: right;">Fines</th>
            <th>Payment Method</th>
            <th>Payment Date</th>
        </tr>
    </thead>
    <tbody>
        @php $sTot = 0; $sPrin = 0; $sInt = 0; $sFine = 0; @endphp
        @foreach($latestRepayments as $item)
            @php $sTot += $item->amount; $sPrin += ($item->principal_paid ?? 0); $sInt += ($item->interest_paid ?? 0); $sFine += ($item->fines_paid ?? 0); @endphp
            <tr>
                <td>#LN-{{ $item->loan_id }}</td>
                <td style="font-weight: bold;">{{ $item->loan->borrower->full_name ?? 'Unknown' }}</td>
                <td style="text-align: right; color: #15803d; font-weight: bold;">{{ number_format($item->amount, 2) }}</td>
                <td style="text-align: right;">{{ number_format($item->principal_paid ?? 0, 2) }}</td>
                <td style="text-align: right; color: #15803d;">{{ number_format($item->interest_paid ?? 0, 2) }}</td>
                <td style="text-align: right; color: #d97706;">{{ number_format($item->fines_paid ?? 0, 2) }}</td>
                <td>{{ strtoupper($item->payment_method ?? 'CASH') }}</td>
                <td>{{ $item->payment_date }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="2" style="text-align: right;">COLLECTION TOTALS:</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($sTot, 2) }}</td>
            <td style="text-align: right; border-bottom: 2px double #0f172a;">{{ number_format($sPrin, 2) }}</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($sInt, 2) }}</td>
            <td style="text-align: right; color: #d97706; border-bottom: 2px double #0f172a;">{{ number_format($sFine, 2) }}</td>
            <td colspan="2"></td>
        </tr>
    </tbody>
</table>
