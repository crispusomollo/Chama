@include('partials.excel_letterhead', ['reportName' => 'LOAN FUNDING RESERVE AUDIT STATEMENT', 'currency' => $currency, 'colspan' => 7])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Date</th>
            <th>Description Memo Details</th>
            <th>Category</th>
            <th>Reference Code</th>
            <th style="text-align: right;">Debit (-)</th>
            <th style="text-align: right;">Credit (+)</th>
            <th style="text-align: right;">Pool Balance</th>
        </tr>
    </thead>
    <tbody>
        @php $sDeb = 0; $sCred = 0; @endphp
        @foreach($transactions as $row)
            @php $sDeb += $row->debit; $sCred += $row->credit; @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i') }}</td>
                <td>{{ $row->description }}</td>
                <td style="text-transform: uppercase;">{{ str_replace('_', ' ', $row->type) }}</td>
                <td>'{{ $row->transaction_code ?? 'N/A' }}</td>
                <td style="text-align: right; color: #dc2626; font-weight: bold;">{{ $row->debit > 0 ? number_format($row->debit, 2) : '-' }}</td>
                <td style="text-align: right; color: #15803d; font-weight: bold;">{{ $row->credit > 0 ? number_format($row->credit, 2) : '-' }}</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($row->balance, 2) }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="4" style="text-align: right;">CONSOLIDATED MOVEMENTS TOTAL:</td>
            <td style="text-align: right; color: #dc2626; border-bottom: 2px double #0f172a;">{{ number_format($sDeb, 2) }}</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($sCred, 2) }}</td>
            <td style="text-align: right; border-bottom: 2px double #0f172a;">{{ number_format($sCred - $sDeb, 2) }}</td>
        </tr>
    </tbody>
</table>

