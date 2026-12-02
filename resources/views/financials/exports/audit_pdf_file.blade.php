<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Security Audit Timeline Directory</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @php $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES'; @endphp

    @include('partials.report_letterhead', [
        'reportName'     => 'SECURITY & FINANCIAL AUDIT TIMELINE DIRECTORY',
        'reportSubtitle' => 'System Governance, Approvals & Financial Mutation Logs',
        'currency'       => $currencyBase,
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="text-align: left;">Log Timestamp</th>
                <th style="text-align: center;">Event Action</th>
                <th style="text-align: left;">Responsible Operator</th>
                <th style="text-align: left;">Audit Log Summary Details</th>
                <th style="text-align: center;">Device IP</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
                <tr>
                    <td style="font-family: monospace; color: #475569;">{{ $log->created_at }}</td>
                    <td style="text-align: center; font-weight: bold; text-transform: uppercase; font-size: 8.5px;">[{{ str_replace('_', ' ', $log->action) }}]</td>
                    <td style="font-weight: bold;">{{ $log->admin_name ?? 'System Process' }}</td>
                    <td>{{ str_replace('KES', $currencyBase, $log->description) }}</td>
                    <td style="text-align: center; font-family: monospace; color: #64748b;">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
