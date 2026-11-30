<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Chama Active Members Directory Audit Statement</title>
    <style>
        /* ========================================== */
        /* 📜 DomPDF OPTIMIZED CORPORATE CORE PRINT CSS */
        /* ========================================== */
        @page { 
            margin: 35px 35px; 
        }
        body { 
            font-family: 'Helvetica', 'Arial', sans-serif; 
            font-size: 10px; 
            line-height: 1.4; 
            color: #1e293b; 
            background-color: #ffffff; 
        }
        .header { 
            border-bottom: 2px solid #0f172a; 
            padding-bottom: 12px; 
            margin-bottom: 20px; 
        }
        .title { 
            font-size: 16px; 
            font-weight: bold; 
            text-transform: uppercase; 
            color: #1e3a8a;
            letter-spacing: 0.5px;
        }
        .meta-text {
            font-size: 9px; 
            color: #64748b; 
            margin-top: 4px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
        }
        th { 
            background-color: #0f172a; 
            color: #ffffff; 
            font-weight: bold; 
            text-transform: uppercase; 
            font-size: 8.5px; 
            padding: 8px 6px; 
            text-align: left; 
            border: 1px solid #0f172a; 
        }
        td { 
            padding: 7px 6px; 
            border-bottom: 1px solid #e2e8f0; 
            font-size: 9px; 
            vertical-align: middle; 
        }
        tr:nth-child(even) { 
            background-color: #f8fafc; 
        }
        .font-mono { 
            font-family: 'Courier', 'Courier New', monospace; 
        }
        .font-bold { 
            font-weight: bold; 
        }
        .text-right {
            text-align: right;
        }
        .footer-notice { 
            position: fixed; 
            bottom: 5px; 
            width: 100%; 
            text-align: center; 
            font-size: 8px; 
            color: #94a3b8; 
            border-top: 1px solid #e2e8f0; 
            padding-top: 6px; 
        }
    </style>
</head>
<body>

    @php
        $title = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA MASTER MEMBERSHIP REGISTER';
    @endphp

    <!-- TOP HEADER METADATA COMPANY IDENTITY TABLE -->
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div class="meta-text">
            <strong>Document Scope:</strong> Identity Particulars Master Directory (Non-Financial Copy) | 
            <strong>Directory Order:</strong> Chronological (Oldest Join Date First) | 
            <strong>Generated:</strong> {{ now()->format('d M Y H:i') }}
        </div>
    </div>

    <!-- THE CLEAN CHRONOLOGICAL MEMBERS DATA TABLE -->
    <table>
        <thead>
            <tr>
                <th style="width: 12%;">System ID</th>
                <th style="width: 25%;">Chama Member Full Name</th>
                <th style="width: 15%;">Contact Number</th>
                <th style="width: 23%;">Email Address</th> 
                <th style="width: 13%;">National ID</th> 
                <th style="width: 12%; text-align: right;">Date Joined</th>
            </tr>
        </thead>
        <tbody>
            @foreach($borrowers as $b)
                <tr>
                    <td class="font-mono font-bold" style="color: #64748b;">#CHM-{{ str_pad($b->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td class="font-bold" style="color: #334155;">{{ $b->full_name }}</td>
                    <td class="font-mono"> {{ $b->contact_no }}</td>
                    <td style="color: #475569;">{{ $b->email }}</td>
                    <td class="font-mono font-bold" style="color: #334155;">{{ $b->tax_id }}</td> 
                    <td class="text-right font-bold" style="color: #475569;">{{ $b->joined_date }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- COMPLIANCE WATERMARK FOOTER -->
    <div class="footer-notice">
        This document serves as an uneditable administrative identification directory copy. Confidentiality rules apply. Sheet page tracking lines.
    </div>

</body>
</html>