<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Central Vault & Inter-Vault Movement Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'CENTRAL VAULT & INTER-VAULT MOVEMENT STATEMENT',
        'reportSubtitle' => "Central Vault: {$currency} " . number_format($centralVaultBalance, 2) . " | Loan Reserve: {$currency} " . number_format($loanReserveBalance, 2) . " | Expenses Vault: {$currency} " . number_format($expensesVaultBalance, 2),
        'currency'       => $currency,
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="width: 14%; text-align: left;">Date & Time</th>
                <th style="width: 36%; text-align: left;">Movement & Destination Details</th>
                <th style="width: 15%; text-align: center;">Category</th>
                <th style="width: 11%; text-align: center;">Ref Code</th>
                <th style="width: 8%; text-align: right;">Debit (-)</th>
                <th style="width: 8%; text-align: right;">Credit (+)</th>
                <th style="width: 8%; text-align: right;">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $sDeb = 0; $sCred = 0; @endphp
            @foreach($centralTransactions as $tx)
                @php $sDeb += $tx->debit; $sCred += $tx->credit; @endphp
                <tr>
                    <td style="font-family: monospace; color: #475569;">{{ \Carbon\Carbon::parse($tx->created_at)->format('Y-m-d H:i') }}</td>
                    <td>
                        <div style="font-weight: bold;">{{ $tx->description }}</div>
                        <div style="font-size: 8px; color: #64748b;">Officer: {{ $tx->officer_name ?? 'System' }}</div>
                    </td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold; font-size: 8px;">{{ str_replace('_', ' ', $tx->type) }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $tx->transaction_code ?? 'N/A' }}</td>
                    <td class="num c-danger">{{ $tx->debit > 0 ? number_format($tx->debit, 2) : '-' }}</td>
                    <td class="num c-shares">{{ $tx->credit > 0 ? number_format($tx->credit, 2) : '-' }}</td>
                    <td class="num c-insurance">{{ number_format($tx->balance, 2) }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="4" style="text-align: right;">CONSOLIDATED CENTRAL VAULT TOTALS:</td>
                <td class="num c-danger">{{ number_format($sDeb, 2) }}</td>
                <td class="num c-shares">{{ number_format($sCred, 2) }}</td>
                <td class="num c-insurance">{{ number_format($sCred - $sDeb, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>

