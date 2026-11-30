<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Audit Report</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 25px; color: #1e293b; background-color: #ffffff; }
        .header { border-bottom: 3px double #334155; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; text-transform: uppercase; color: #0f172a; }
        .meta { font-size: 11px; color: #64748b; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 11px; }
        th { background-color: #f1f5f9; color: #475569; font-weight: bold; text-transform: uppercase; padding: 10px; border: 1px solid #cbd5e1; text-align: left; }
        td { padding: 10px; border: 1px solid #e2e8f0; }
        .timestamp { font-family: monospace; color: #94a3b8; }
        .badge { font-weight: bold; text-transform: uppercase; font-size: 9px; color: #334155; }
    </style>
</head>
<body>

    @php
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA SECURITY AUDIT TIMELINE DIRECTORY';
        $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    @endphp

    {{-- DOCUMENT LETTERHEAD HEADER --}}
    <div class="header">
        <div class="title">{{ $brandingTitle }}</div>
        <div class="meta">Generated: {{ now()->format('d M Y H:i') }} | Base Accounting Currency Units: {{ $currencyBase }}</div>
    </div>

    {{-- SECURE REGISTER TABLES --}}
    <table>
        <thead>
            <tr>
                <th>Log Timestamp</th>
                <th>Event Action</th>
                <th>Responsible System Operator</th>
                <th>Audit Log Summary Details</th>
                <th>Device IP</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
                <tr>
                    <td class="timestamp">{{ $log->created_at }}</td>
                    <td><span class="badge">[{{ str_replace('_', ' ', $log->action) }}]</span></td>
                    <td style="font-weight: bold;">{{ $log->admin_name ?? 'System Process' }}</td>
                    <td>{{ str_replace('KES', $currencyBase, $log->description) }}</td>
                    <td class="timestamp">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>

