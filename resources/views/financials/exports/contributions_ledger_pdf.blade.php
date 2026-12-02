<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Master Contributions Unified General Ledger Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'MASTER CONTRIBUTIONS GENERAL LEDGER',
        'reportSubtitle' => 'Unified Consolidated Double-Entry Capital Audit Roll Statement',
        'currency'       => $currency,
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="width: 14%; text-align: left;">Receipt No.</th>
                <th style="width: 12%; text-align: left;">Payment Date</th>
                <th style="width: 24%; text-align: left;">Member Profile Name</th>
                <th style="width: 14%; text-align: center;">Category</th>
                <th style="width: 22%; text-align: left;">Description Memo</th>
                <th style="width: 14%; text-align: right;">Gross Cash Paid (+)</th>
            </tr>
        </thead>
        <tbody>
            @php $sumGross = 0; @endphp
            @forelse($transactions as $row)
                @php $sumGross += $row->amount; @endphp
                <tr>
                    <td style="font-family: monospace; font-weight: bold; color: #1d4ed8;">{{ $row->receipt_no ?? 'VCH-'.str_pad($row->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-family: monospace; color: #475569;">{{ \Carbon\Carbon::parse($row->contribution_date)->format('Y-m-d') }}</td>
                    <td style="font-weight: bold;">{{ $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Chama Admin Pool' }}</td>
                    <td style="text-align: center; text-transform: uppercase; font-weight: bold; font-size: 8.5px;">{{ $row->type }}</td>
                    <td style="color: #475569;">{{ $row->notes ?? 'Official scheduled contribution deposit' }}</td>
                    <td class="num c-shares">{{ $currency }} {{ number_format($row->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align: center; padding: 20px; color: #94a3b8;">No contribution records found.</td></tr>
            @endforelse
            <tr class="std-totals-row">
                <td colspan="5" style="text-align: right;">CONSOLIDATED GROSS COLLECTIONS TOTAL:</td>
                <td class="num c-shares">{{ $currency }} {{ number_format($sumGross, 2) }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
