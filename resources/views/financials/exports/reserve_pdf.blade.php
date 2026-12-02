<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Funding Reserve Audit Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'LOAN FUNDING RESERVE AUDIT STATEMENT',
        'reportSubtitle' => 'Dedicated Lending Capital, Repayments, Interest & Fines Ledger',
        'currency'       => $currency,
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="width: 14%; text-align: left;">Date</th>
                <th style="width: 38%; text-align: left;">Description Memo Details</th>
                <th style="width: 11%; text-align: center;">Category</th>
                <th style="width: 10%; text-align: center;">Ref Code</th>
                <th style="width: 9%; text-align: right;">Debit (-)</th>
                <th style="width: 9%; text-align: right;">Credit (+)</th>
                <th style="width: 9%; text-align: right;">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $sumDebit = 0; $sumCredit = 0; @endphp
            @forelse($transactions as $row)
                @php $sumDebit += $row->debit; $sumCredit += $row->credit; @endphp
                <tr>
                    <td style="font-family: monospace; color: #475569;">{{ \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i') }}</td>
                    <td>
                        <div style="font-weight: bold; color: #0f172a;">{{ $row->description }}</div>
                        <div style="font-size: 8px; color: #64748b;">Officer: {{ $row->officer_name ?? 'System' }}</div>
                    </td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold; font-size: 8px;">{{ str_replace('_', ' ', $row->type) }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $row->transaction_code ?? 'N/A' }}</td>
                    <td class="num c-danger">{{ $row->debit > 0 ? number_format($row->debit, 2) : '-' }}</td>
                    <td class="num c-shares">{{ $row->credit > 0 ? number_format($row->credit, 2) : '-' }}</td>
                    <td class="num" style="font-weight: bold;">{{ number_format($row->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align: center; padding: 20px; color: #94a3b8;">No loan reserve transactions recorded.</td></tr>
            @endforelse
            <tr class="std-totals-row">
                <td colspan="4" style="text-align: right;">CONSOLIDATED MOVEMENTS TOTAL:</td>
                <td class="num c-danger">{{ number_format($sumDebit, 2) }}</td>
                <td class="num c-shares">{{ number_format($sumCredit, 2) }}</td>
                <td class="num">{{ number_format($sumCredit - $sumDebit, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
