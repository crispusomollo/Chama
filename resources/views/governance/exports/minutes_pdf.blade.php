<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Minutes - {{ $meeting->sitting_number }}</title>
    <style>
        @page {
            margin: 22px 26px 38px 26px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
        }

        /* EXECUTIVE MASTHEAD BANNER */
        .masthead {
            background-color: #0f172a;
            color: #ffffff;
            padding: 18px 20px;
            border-bottom: 4px solid #4f46e5;
            margin-bottom: 14px;
        }
        .masthead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-kicker {
            font-size: 9px;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #93c5fd;
            font-weight: bold;
        }
        .brand-main {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #ffffff;
            margin-top: 3px;
        }
        .doc-subtitle {
            font-size: 11px;
            color: #cbd5e1;
            margin-top: 3px;
        }
        .ref-pill {
            display: inline-block;
            background-color: #4f46e5;
            color: #ffffff;
            font-size: 11px;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 4px;
            letter-spacing: 0.6px;
        }
        .status-pill-header {
            display: inline-block;
            margin-top: 6px;
            background-color: #1e293b;
            border: 1px solid #334155;
            color: #34d399;
            font-size: 8.5px;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            text-transform: uppercase;
        }

        /* SITTING DOSSIER METADATA CARD */
        .meta-card {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
        }
        .meta-card td {
            width: 33.33%;
            padding: 8px 11px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            vertical-align: top;
        }
        .meta-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }
        .meta-value {
            font-size: 10.5px;
            font-weight: bold;
            color: #0f172a;
        }

        /* 4-COLUMN ATTENDANCE KPI STRIP */
        .kpi-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .kpi-strip td {
            width: 25%;
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            text-align: center;
            background-color: #ffffff;
        }
        .kpi-num {
            font-size: 14px;
            font-weight: bold;
            display: block;
        }
        .kpi-lbl {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: bold;
        }

        /* SECTION HEADERS WITH INDIGO LEFT ACCENT */
        .section-header {
            background-color: #f1f5f9;
            border-left: 4px solid #4f46e5;
            border-top: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #cbd5e1;
            padding: 6px 10px;
            margin-top: 15px;
            margin-bottom: 0;
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
            page-break-after: avoid;
        }

        /* DATA TABLES */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.data-table th {
            background-color: #1e293b;
            color: #f8fafc;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #1e293b;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        table.data-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 9.8px;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        /* STATUS BADGES */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8px;
            font-weight: bold;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .b-green  { background-color: #dcfce7; color: #166534; }
        .b-amber  { background-color: #fef3c7; color: #92400e; }
        .b-red    { background-color: #fee2e2; color: #991b1b; }
        .b-blue   { background-color: #dbeafe; color: #1e40af; }
        .b-gray   { background-color: #f1f5f9; color: #475569; }

        /* CONTENT BOXES */
        .content-box {
            border: 1px solid #e2e8f0;
            border-top: none;
            padding: 10px 12px;
            background-color: #ffffff;
            margin-bottom: 12px;
        }
        .sub-heading {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #4f46e5;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }
        .pre-text {
            white-space: pre-line;
            color: #334155;
            font-size: 10px;
        }

        /* FORMAL SIGNATURE BLOCKS */
        .signatures {
            margin-top: 22px;
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 48%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 10px 14px;
            vertical-align: top;
        }
        .sig-spacer {
            width: 4% !important;
            border: none !important;
            background: transparent !important;
        }
        .sig-role {
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #4f46e5;
            font-weight: bold;
        }
        .sig-space {
            height: 34px;
            border-bottom: 1px dashed #64748b;
            margin-bottom: 6px;
        }
        .sig-name {
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
        }
        .sig-date {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 2px;
        }

        /* FOOTER */
        .footer {
            position: fixed;
            bottom: -24px;
            left: 0;
            right: 0;
            font-size: 8.5px;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            text-align: center;
        }
    </style>
</head>
<body>

    @php
        $presentOnly = $meeting->attendances->where('status', 'present')->count();
        $lateCount   = $meeting->attendances->where('status', 'late')->count();
        $excusedCnt  = $meeting->attendances->where('status', 'excused')->count();
        $absentCount = $meeting->attendances->where('status', 'absent')->count();
        $quorumCount = $presentOnly + $lateCount;
    @endphp

    <div class="footer">
        {{ $brandingTitle }} &bull; Official Authenticated Record ({{ $meeting->sitting_number ?? 'SIT-' . $meeting->id }}) &bull; Generated {{ now()->format('d M Y, H:i') }}
    </div>

    {{-- DARK EXECUTIVE MASTHEAD --}}
    <div class="masthead">
        <table class="masthead-table">
            <tr>
                <td style="width: 72%; vertical-align: middle;">
                    <div class="brand-kicker">{{ $brandingTitle }}</div>
                    <div class="brand-main">{{ $meeting->title }}</div>
                    <div class="doc-subtitle">Official Sitting Minutes, Roll Call &amp; Resolutions Dossier</div>
                </td>
                <td style="width: 28%; text-align: right; vertical-align: middle;">
                    <div class="ref-pill">{{ $meeting->sitting_number ?? 'SIT-' . $meeting->id }}</div><br>
                    <div class="status-pill-header">Status: {{ strtoupper(str_replace('_', ' ', $meeting->status)) }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- SITTING METADATA GRID --}}
    <table class="meta-card">
        <tr>
            <td>
                <span class="meta-label">Sitting Date &amp; Time</span>
                <span class="meta-value">
                    {{ $meeting->meeting_date->format('D, d M Y') }}
                    @if($meeting->start_time) &bull; {{ \Carbon\Carbon::parse($meeting->start_time)->format('h:i A') }} @endif
                </span>
            </td>
            <td>
                <span class="meta-label">Sitting Classification</span>
                <span class="meta-value">{{ strtoupper(str_replace('_', ' ', $meeting->meeting_type)) }} SITTING</span>
            </td>
            <td>
                <span class="meta-label">Quorum Verification</span>
                <span class="meta-value" style="color: {{ $meeting->quorum_met ? '#15803d' : '#b91c1c' }};">
                    {{ $quorumCount }} / {{ $meeting->quorum_required }} ({{ $meeting->quorum_met ? 'QUORUM MET' : 'SHORTFALL' }})
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="meta-label">Presiding Chairperson</span>
                <span class="meta-value">{{ $meeting->chairperson?->full_name ?? 'Unassigned' }}</span>
            </td>
            <td>
                <span class="meta-label">Recording Secretary</span>
                <span class="meta-value">{{ $meeting->secretary?->full_name ?? 'Unassigned' }}</span>
            </td>
            <td>
                <span class="meta-label">Mode &amp; Venue / Link</span>
                <span class="meta-value">{{ ucfirst($meeting->location_type) }}{{ $meeting->venue_or_link ? ' — ' . $meeting->venue_or_link : '' }}</span>
            </td>
        </tr>
    </table>

    {{-- ATTENDANCE SUMMARY STRIP --}}
    <table class="kpi-strip">
        <tr>
            <td>
                <span class="kpi-num" style="color: #15803d;">{{ $presentOnly }}</span>
                <span class="kpi-lbl">Present On Time</span>
            </td>
            <td>
                <span class="kpi-num" style="color: #b45309;">{{ $lateCount }}</span>
                <span class="kpi-lbl">Late Arrivals</span>
            </td>
            <td>
                <span class="kpi-num" style="color: #1d4ed8;">{{ $excusedCnt }}</span>
                <span class="kpi-lbl">Excused / Apology</span>
            </td>
            <td>
                <span class="kpi-num" style="color: #b91c1c;">{{ $absentCount }}</span>
                <span class="kpi-lbl">Absent Unexcused</span>
            </td>
        </tr>
    </table>

    {{-- 1. ROLL CALL --}}
    <div class="section-header">1. Attendance Register &amp; Roll Call</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 31%;">Member Name</th>
                <th style="width: 15%;">Attendance</th>
                <th style="width: 13%;">Arrival</th>
                <th style="width: 18%; text-align: right;">Fine ({{ $currency }})</th>
                <th style="width: 18%; text-align: center;">Obligation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($meeting->attendances as $idx => $att)
                @php
                    $attBadge = match($att->status) {
                        'present' => 'b-green',
                        'late'    => 'b-amber',
                        'excused' => 'b-blue',
                        'absent'  => 'b-red',
                        default   => 'b-gray',
                    };
                    $fineBadge = match($att->fine_status) {
                        'paid'    => 'b-green',
                        'unpaid', 'partial' => 'b-amber',
                        'waived'  => 'b-gray',
                        default   => 'b-gray',
                    };
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $att->borrower?->full_name ?? 'Member #' . $att->borrower_id }}</strong></td>
                    <td><span class="badge {{ $attBadge }}">{{ strtoupper($att->status) }}</span></td>
                    <td>{{ $att->arrival_time ? \Carbon\Carbon::parse($att->arrival_time)->format('H:i') : '—' }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $att->fine_amount > 0 ? number_format($att->fine_amount, 2) : '—' }}</td>
                    <td style="text-align: center;">
                        @if($att->fine_amount > 0 || $att->fine_status !== 'none')
                            <span class="badge {{ $fineBadge }}">{{ strtoupper($att->fine_status) }}</span>
                        @else
                            <span style="color: #94a3b8;">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- 2. AGENDA & MATTERS ARISING --}}
    <div class="section-header">2. Sitting Agenda &amp; Matters Arising</div>
    <div class="content-box">
        <div class="sub-heading">Published Order of Business (Agenda)</div>
        <div class="pre-text" style="margin-bottom: 10px;">{{ $meeting->agenda ?: 'Standard Chama sitting order of business.' }}</div>

        <div class="sub-heading" style="border-top: 1px dashed #cbd5e1; padding-top: 8px;">Matters Arising From Previous Minutes</div>
        <div class="pre-text">{{ $meeting->matters_arising ?: 'No matters arising recorded.' }}</div>
    </div>

    {{-- 3. DELIBERATIONS & MINUTES --}}
    <div class="section-header">3. Deliberations &amp; Official Minutes</div>
    <div class="content-box">
        <div class="pre-text">{{ $meeting->minutes_body ?: 'No detailed deliberations entered for this sitting.' }}</div>
    </div>

    {{-- 4. RESOLUTIONS & VOTING --}}
    <div class="section-header">4. Formal Resolutions &amp; Voting Register</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 13%;">Code</th>
                <th style="width: 45%;">Motion / Resolution</th>
                <th style="width: 26%;">Vote Tally (For / Against / Abstain)</th>
                <th style="width: 16%; text-align: center;">Outcome</th>
            </tr>
        </thead>
        <tbody>
            @forelse($meeting->resolutions as $res)
                @php
                    $outBadge = match($res->outcome) {
                        'passed'   => 'b-green',
                        'rejected' => 'b-red',
                        'deferred' => 'b-amber',
                        default    => 'b-gray',
                    };
                @endphp
                <tr>
                    <td><strong style="color: #4f46e5;">{{ $res->resolution_code }}</strong></td>
                    <td>
                        <strong>{{ $res->title }}</strong>
                        @if($res->description)<br><span style="color: #475569; font-size: 9px;">{{ $res->description }}</span>@endif
                    </td>
                    <td><strong>{{ $res->votes_for }}</strong> For &bull; <strong>{{ $res->votes_against }}</strong> Against &bull; <strong>{{ $res->votes_abstain }}</strong> Abstain</td>
                    <td style="text-align: center;"><span class="badge {{ $outBadge }}">{{ strtoupper($res->outcome) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" style="color: #64748b; text-align: center;">No formal resolutions recorded during this sitting.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 5. ACTION ITEMS --}}
    <div class="section-header">5. Action Items &amp; Committee Follow-Ups</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 46%;">Action Item / Deliverable</th>
                <th style="width: 24%;">Assigned Official / Member</th>
                <th style="width: 15%;">Due Date</th>
                <th style="width: 15%; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($meeting->actionItems as $item)
                <tr>
                    <td><strong>{{ $item->task_title }}</strong></td>
                    <td>{{ $item->assignee?->full_name ?? 'General Committee' }}</td>
                    <td>{{ $item->due_date ? $item->due_date->format('d M Y') : '—' }}</td>
                    <td style="text-align: center;">
                        <span class="badge {{ $item->status === 'completed' ? 'b-green' : 'b-amber' }}">
                            {{ strtoupper($item->status) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color: #64748b; text-align: center;">No follow-up action items assigned.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ATTESTATION & SIGNATURES --}}
    <table class="signatures">
        <tr>
            <td>
                <div class="sig-role">Confirmed By — Presiding Chairperson</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $meeting->chairperson?->full_name ?? 'Presiding Chairperson' }}</div>
                <div class="sig-date">Signature &amp; Date: ________________________</div>
            </td>
            <td class="sig-spacer"></td>
            <td>
                <div class="sig-role">Attested By — Recording Secretary</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $meeting->secretary?->full_name ?? 'Recording Secretary' }}</div>
                <div class="sig-date">Signature &amp; Date: ________________________</div>
            </td>
        </tr>
    </table>

</body>
</html>
