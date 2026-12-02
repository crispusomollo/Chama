@include('partials.excel_letterhead', ['reportName' => 'GENERAL CONTRIBUTIONS DIRECTORY', 'colspan' => 7])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Chama Member Name</th>
            <th style="text-align: right;">Gross Value</th>
            <th style="text-align: right;">Shares Allocation</th>
            <th style="text-align: right;">Insurance Pool</th>
            <th>Allocation Type</th>
            <th>Target Period</th>
            <th>Posting Date</th>
        </tr>
    </thead>
    <tbody>
        @php $sumGross = 0; $sumShares = 0; $sumInsurance = 0; @endphp
        @foreach($contributions as $c)
            @php $sumGross += $c->amount; $sumShares += ($c->shares_amount ?? 0); $sumInsurance += ($c->insurance_amount ?? 0); @endphp
            <tr>
                <td style="font-weight: bold;">{{ $c->borrower->full_name }}</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($c->amount, 2) }}</td>
                <td style="text-align: right; color: #15803d;">{{ number_format($c->shares_amount ?? 0, 2) }}</td>
                <td style="text-align: right; color: #1d4ed8;">{{ number_format($c->insurance_amount ?? 0, 2) }}</td>
                <td style="text-transform: uppercase;">{{ $c->type }}</td>
                <td>{{ $c->period }}</td>
                <td>{{ $c->contribution_date }}</td>
            </tr>
        @endforeach
        <tr style="font-weight: bold; background-color: #f1f5f9;">
            <td style="text-align: right;">GRAND TOTAL ACCUMULATIONS:</td>
            <td style="text-align: right; border-bottom: 2px double #0f172a;">{{ number_format($sumGross, 2) }}</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($sumShares, 2) }}</td>
            <td style="text-align: right; color: #1d4ed8; border-bottom: 2px double #0f172a;">{{ number_format($sumInsurance, 2) }}</td>
            <td colspan="3"></td>
        </tr>
    </tbody>
</table>
