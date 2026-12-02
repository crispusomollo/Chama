<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Chama Active Members Directory Audit Statement</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b;">

    @include('partials.report_letterhead', [
        'reportName'     => 'MASTER MEMBERSHIP DIRECTORY REGISTER',
        'reportSubtitle' => 'Chronological Identity Particulars Directory (Non-Financial Copy)',
    ])

    <table class="std-table">
        <thead>
            <tr>
                <th style="width: 12%; text-align: left;">System ID</th>
                <th style="width: 25%; text-align: left;">Chama Member Full Name</th>
                <th style="width: 15%; text-align: left;">Contact Number</th>
                <th style="width: 23%; text-align: left;">Email Address</th> 
                <th style="width: 13%; text-align: left;">National ID</th> 
                <th style="width: 12%; text-align: right;">Date Joined</th>
            </tr>
        </thead>
        <tbody>
            @foreach($borrowers as $b)
                <tr>
                    <td style="font-family: monospace; font-weight: bold; color: #475569;">#CHM-{{ str_pad($b->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight: bold;">{{ $b->full_name }}</td>
                    <td style="font-family: monospace;">{{ $b->contact_no }}</td>
                    <td>{{ $b->email }}</td>
                    <td style="font-family: monospace; font-weight: bold;">{{ $b->tax_id }}</td> 
                    <td style="text-align: right; font-weight: bold;">{{ $b->joined_date }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
