<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Unified Master General Ledger Extract</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'UNIFIED MASTER GENERAL LEDGER EXTRACT',
        'reportSubtitle' => 'Complete Double-Entry Audit Trail Across Capital Partitions',
        'currency'       => $currency,
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Posting Date</th>
                <th style="text-align: left;">Member Profile Details</th>
                <th style="text-align: center;">Fund Partition</th>
                <th style="text-align: left;">Description Memo Remarks</th>
                <th style="text-align: right;">Debit Outflow</th>
                <th style="text-align: right;">Credit Inflow</th>
            </tr>
        </thead>
        <tbody>
            @php $sumDebit = 0; $sumCredit = 0; @endphp
            @foreach($transactions as $row)
                @php $sumDebit += $row->debit; $sumCredit += $row->credit; @endphp
                <tr>
                    <td style="font-family: monospace;">{{ $row->date }}</td>
                    <td style="font-weight: bold;">{{ $row->member_name }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-size: 8.5px; font-weight: bold;">[{{ $row->pool_type }}]</td>
                    <td>{{ $row->description }}</td>
                    <td class="num {{ $row->debit > 0 ? 'c-danger' : '' }}">{{ $row->debit > 0 ? number_format($row->debit, 2) : '0.00' }}</td>
                    <td class="num {{ $row->credit > 0 ? 'c-shares' : '' }}">{{ $row->credit > 0 ? number_format($row->credit, 2) : '0.00' }}</td>
                </tr>
            @endforeach
            <tr class="std-totals-row">
                <td colspan="4" style="text-align: right;">LEDGER TOTALS:</td>
                <td class="num c-danger">{{ number_format($sumDebit, 2) }}</td>
                <td class="num c-shares">{{ number_format($sumCredit, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
