@include('partials.excel_letterhead', ['reportName' => 'SECURITY & FINANCIAL AUDIT TIMELINE DIRECTORY', 'colspan' => 5])
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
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
                <td>{{ $log->created_at }}</td>
                <td style="font-weight: bold; text-transform: uppercase;">{{ str_replace('_', ' ', $log->action) }}</td>
                <td>{{ $log->admin_name ?? 'System Process' }} ({{ $log->admin_email ?? 'N/A' }})</td>
                <td>{{ $log->description }}</td>
                <td style="text-align: center;">{{ $log->ip_address ?? '127.0.0.1' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
