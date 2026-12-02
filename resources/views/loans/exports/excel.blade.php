@include('partials.excel_letterhead', ['reportName' => 'MASTER LOANS ACCOUNTABILITY DIRECTORY', 'colspan' => 8])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Loan Ref</th>
            <th>Borrower Full Name</th>
            <th style="text-align: right;">Principal Borrowed</th>
            <th style="text-align: right;">Net Disbursed</th>
            <th style="text-align: right;">Interest Charged</th>
            <th style="text-align: right;">Fines Accrued</th>
            <th style="text-align: right;">Balance Owed</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @php $sPrin = 0; $sDisb = 0; $sInt = 0; $sFine = 0; $sBal = 0; @endphp
        @foreach($loans as $loan)
            @php $nd = $loan->net_disbursed_amount ?? $loan->amount; $sPrin += $loan->amount; $sDisb += $nd; $sInt += ($loan->interest_amount ?? 0); $sFine += ($loan->penalty_amount ?? 0); $sBal += $loan->balance; @endphp
            <tr>
                <td>#LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}</td>
                <td style="font-weight: bold;">{{ $loan->borrower->full_name ?? 'Unknown' }}</td>
                <td style="text-align: right;">{{ number_format($loan->amount, 2) }}</td>
                <td style="text-align: right; color: #1d4ed8;">{{ number_format($nd, 2) }}</td>
                <td style="text-align: right; color: #15803d;">{{ number_format($loan->interest_amount ?? 0, 2) }}</td>
                <td style="text-align: right; color: #d97706;">{{ number_format($loan->penalty_amount ?? 0, 2) }}</td>
                <td style="text-align: right; color: #dc2626; font-weight: bold;">{{ number_format($loan->balance, 2) }}</td>
                <td style="text-transform: uppercase;">{{ $loan->loan_status }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="2" style="text-align: right;">PORTFOLIO TOTALS:</td>
            <td style="text-align: right; border-bottom: 2px double #0f172a;">{{ number_format($sPrin, 2) }}</td>
            <td style="text-align: right; color: #1d4ed8; border-bottom: 2px double #0f172a;">{{ number_format($sDisb, 2) }}</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($sInt, 2) }}</td>
            <td style="text-align: right; color: #d97706; border-bottom: 2px double #0f172a;">{{ number_format($sFine, 2) }}</td>
            <td style="text-align: right; color: #dc2626; border-bottom: 2px double #0f172a;">{{ number_format($sBal, 2) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>
