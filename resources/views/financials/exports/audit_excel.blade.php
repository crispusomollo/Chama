@php
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA SECURITY AUDIT TIMELINE DIRECTORY';
    $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
@endphp

<table>
    <thead>
        <tr>
            <th colspan="5" style="font-size: 16px; font-weight: bold; text-align: center; background-color: #f1f5f9;">{{ strtoupper($brandingTitle) }}</th>
        </tr>
        <tr>
            <th colspan="5" style="font-size: 11px; text-align: center; color: #64748b;">Immutable System Activity Log Trails | Current Currency Denomination: {{ $currencyBase }}</th>
        </tr>
        <tr></tr>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th>Log Timestamp</th>
            <th>Trigger Action Event</th>
            <th>Responsible System Operator</th>
            <th>Audit Description Summary Details</th>
            <th>Operator Device IP</th>
        </tr>
    </thead>
    <tbody>
        @foreach($logs as $log)
            <tr>
                <td style="font-family: monospace;">{{ $log->created_at }}</td>
                <td style="font-weight: bold; text-transform: uppercase;">{{ str_replace('_', ' ', $log->action) }}</td>
                <td>{{ $log->admin_name ?? 'System Process' }} ({{ $log->admin_email ?? 'N/A' }})</td>
                <td>{{ $log->description }}</td>
                <td style="font-family: monospace; text-align: center;">{{ $log->ip_address ?? '0.0.0.0' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

