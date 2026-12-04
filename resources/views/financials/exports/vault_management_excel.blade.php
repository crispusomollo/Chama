@include('partials.excel_letterhead', ['reportName' => 'CENTRAL VAULT & INTER-VAULT MOVEMENT STATEMENT', 'currency' => $currency, 'colspan' => 7])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <th>Date & Time</th>
            <th>Movement & Destination Details</th>
            <th>Category</th>
            <th>Reference Code</th>
            <th style="text-align: right;">Outflow / Debit (-)</th>
            <th style="text-align: right;">Inflow / Credit (+)</th>
            <th style="text-align: right;">Central Vault Balance</th>
        </tr>
    </thead>
    <tbody>
        @php $sDeb = 0; $sCred = 0; @endphp
        @foreach($centralTransactions as $tx)
            @php $sDeb += $tx->debit; $sCred += $tx->credit; @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($tx->created_at)->format('Y-m-d H:i') }}</td>
                <td>{{ $tx->description }}</td>
                <td style="text-transform: uppercase;">{{ str_replace('_', ' ', $tx->type) }}</td>
                <td>'{{ $tx->transaction_code ?? 'N/A' }}</td>
                <td style="text-align: right; color: #dc2626; font-weight: bold;">{{ $tx->debit > 0 ? number_format($tx->debit, 2) : '-' }}</td>
                <td style="text-align: right; color: #15803d; font-weight: bold;">{{ $tx->credit > 0 ? number_format($tx->credit, 2) : '-' }}</td>
                <td style="text-align: right; color: #1d4ed8; font-weight: bold;">{{ number_format($tx->balance, 2) }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="4" style="text-align: right;">CONSOLIDATED CENTRAL VAULT TOTALS:</td>
            <td style="text-align: right; color: #dc2626; border-bottom: 2px double #0f172a;">{{ number_format($sDeb, 2) }}</td>
            <td style="text-align: right; color: #15803d; border-bottom: 2px double #0f172a;">{{ number_format($sCred, 2) }}</td>
            <td style="text-align: right; color: #1d4ed8; border-bottom: 2px double #0f172a;">{{ number_format($sCred - $sDeb, 2) }}</td>
        </tr>
    </tbody>
</table>

