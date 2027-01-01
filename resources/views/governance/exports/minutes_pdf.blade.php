<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Minutes - {{ $meeting->sitting_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.5;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            color: #111827;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            color: #3730a3;
            margin-top: 4px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            background: #f9fafb;
        }
        .meta-table td {
            padding: 6px 10px;
            border: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            background: #111827;
            color: #ffffff;
            padding: 5px 10px;
            margin-top: 16px;
            margin-bottom: 8px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.data-table th {
            background: #f3f4f6;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #d1d5db;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        table.data-table td {
            padding: 6px 8px;
            border: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .box {
            border: 1px solid #e5e7eb;
            padding: 10px;
            background: #ffffff;
            white-space: pre-line;
        }
        .signatures {
            margin-top: 36px;
            width: 100%;
            border-collapse: collapse;
        }
        .signatures td {
            width: 50%;
            padding-top: 28px;
            padding-right: 24px;
            vertical-align: bottom;
        }
        .sig-line {
            border-top: 1px solid #111827;
            padding-top: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .footer {
            margin-top: 24px;
            font-size: 9px;
            color: #6b7280;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="brand">{{ $brandingTitle }}</div>
        <div class="doc-title">OFFICIAL SITTING MINUTES & RESOLUTIONS RECORD — {{ $meeting->sitting_number ?? 'SIT-' . $meeting->id }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>Sitting Title:</strong> {{ $meeting->title }}</td>
            <td><strong>Type:</strong> {{ strtoupper(str_replace('_', ' ', $meeting->meeting_type)) }}</td>
            <td><strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $meeting->status)) }}</td>
        </tr>
        <tr>
            <td><strong>Date:</strong> {{ $meeting->meeting_date->format('d M Y') }}</td>
            <td><strong>Time:</strong> {{ $meeting->start_time ? \Carbon\Carbon::parse($meeting->start_time)->format('h:i A') : 'N/A' }}</td>
            <td><strong>Mode / Venue:</strong> {{ ucfirst($meeting->location_type) }} ({{ $meeting->venue_or_link ?? 'N/A' }})</td>
        </tr>
        <tr>
            <td><strong>Chairperson:</strong> {{ $meeting->chairperson?->full_name ?? 'Unassigned' }}</td>
            <td><strong>Secretary:</strong> {{ $meeting->secretary?->full_name ?? 'Unassigned' }}</td>
            <td><strong>Quorum:</strong> {{ $meeting->attendances->whereIn('status', ['present', 'late'])->count() }} / {{ $meeting->quorum_required }} ({{ $meeting->quorum_met ? 'MET' : 'NOT MET' }})</td>
        </tr>
    </table>

    <div class="section-title">1. Attendance Register & Roll Call</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 32%;">Member Name</th>
                <th style="width: 16%;">Status</th>
                <th style="width: 14%;">Arrival</th>
                <th style="width: 16%;">Fine ({{ $currency }})</th>
                <th style="width: 16%;">Fine Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($meeting->attendances as $idx => $att)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $att->borrower?->full_name ?? 'Member #' . $att->borrower_id }}</td>
                    <td>{{ strtoupper($att->status) }}</td>
                    <td>{{ $att->arrival_time ?? '—' }}</td>
                    <td>{{ $att->fine_amount > 0 ? number_format($att->fine_amount, 2) : '0.00' }}</td>
                    <td>{{ strtoupper($att->fine_status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">2. Agenda & Matters Arising</div>
    <div class="box"><strong>Agenda:</strong>
{{ $meeting->agenda ?: 'Standard order of business.' }}

<strong>Matters Arising:</strong>
{{ $meeting->matters_arising ?: 'None recorded.' }}</div>

    <div class="section-title">3. Deliberations & Minutes</div>
    <div class="box">{{ $meeting->minutes_body ?: 'No detailed proceedings entered.' }}</div>

    <div class="section-title">4. Resolutions & Voting Outcomes</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 14%;">Code</th>
                <th style="width: 44%;">Resolution / Motion</th>
                <th style="width: 26%;">Votes (For / Against / Abstain)</th>
                <th style="width: 16%;">Outcome</th>
            </tr>
        </thead>
        <tbody>
            @forelse($meeting->resolutions as $res)
                <tr>
                    <td><strong>{{ $res->resolution_code }}</strong></td>
                    <td>
                        <strong>{{ $res->title }}</strong>
                        @if($res->description)<br><span style="color:#4b5563;">{{ $res->description }}</span>@endif
                    </td>
                    <td>{{ $res->votes_for }} For / {{ $res->votes_against }} Against / {{ $res->votes_abstain }} Abstain</td>
                    <td><strong>{{ strtoupper($res->outcome) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="4">No formal resolutions recorded during this sitting.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">5. Action Items & Follow-Up Tasks</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 46%;">Action Item</th>
                <th style="width: 24%;">Assigned To</th>
                <th style="width: 15%;">Due Date</th>
                <th style="width: 15%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($meeting->actionItems as $item)
                <tr>
                    <td>{{ $item->task_title }}</td>
                    <td>{{ $item->assignee?->full_name ?? 'Committee' }}</td>
                    <td>{{ $item->due_date ? $item->due_date->format('d M Y') : '—' }}</td>
                    <td>{{ strtoupper($item->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No action items assigned.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line">
                    Chairperson Signature & Date<br>
                    <span style="font-weight:normal;">{{ $meeting->chairperson?->full_name ?? 'Presiding Chairperson' }}</span>
                </div>
            </td>
            <td>
                <div class="sig-line">
                    Secretary Signature & Date<br>
                    <span style="font-weight:normal;">{{ $meeting->secretary?->full_name ?? 'Recording Secretary' }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Generated via Chama Governance & ERP System on {{ now()->format('d M Y, H:i') }}
    </div>

</body>
</html>

