<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chama_Master_Ledger_Hub_Report_{{ date('Y-m-d_His') }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 11px; color: #1e293b; padding: 25px; line-height: 1.4; background: #fff; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 16px; font-weight: 800; text-transform: uppercase; color: #0f172a; letter-spacing: 0.5px; }
        .cards-table { width: 100%; border-collapse: separate; border-spacing: 15px 0; margin: 15px 0 25px -15px; }
        .metric-card { background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 12px; width: 33.33%; text-align: left; }
        .card-label { font-size: 8px; text-transform: uppercase; color: #64748b; font-weight: bold; letter-spacing: 0.5px; }
        .card-val { font-size: 15px; font-weight: 900; color: #0f172a; margin-top: 4px; font-family: monospace; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table.data-table th { background: #f1f5f9; font-weight: bold; color: #475569; text-transform: uppercase; font-size: 9px; padding: 10px; border: 1px solid #e2e8f0; text-align: left; }
        table.data-table td { padding: 10px; border-bottom: 1px solid #f1f5f9; border-left: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; font-size: 11px; }
        .font-mono { font-family: monospace; font-weight: bold; }
        .text-green { color: #16a34a; }
        .badge { font-weight: bold; font-size: 9px; padding: 3px 6px; border-radius: 6px; display: inline-block; }
        
        /* 🖨️ STRICT LANDSCAPE PRINT FORMATTING ENGINE CONTROLS */
        @media print { 
            body { padding: 0; background: #fff; color: #000; } 
            .no-print { display: none; }
            table.data-table th { background: #e2e8f0 !important; color: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .metric-card { background: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: landscape; margin: 1.2cm; }
        }
    </style>
</head>
<body>

    {{-- DOCUMENT HEADER ROW --}}
    <div class="header">
        <div class="title">{{ $brandingTitle }}</div>
        <div style="margin-top: 4px; font-size: 10px; color: #475569; font-weight: bold; text-transform: uppercase; tracking-wider;">Master Ledger Hub Statement Audit Trail</div>
    </div>

    <div style="width: 100%; display: flex; justify-content: space-between; margin-bottom: 20px; color: #64748b; font-size: 10px;">
        <div><strong>Statement Date:</strong> {{ date('d M Y H:i:s') }}</div>
        <div style="text-align: right;"><strong>Extraction Scope:</strong> All Verified Settled Accounts Inflows</div>
    </div>

    {{-- SUMMARY ASSET PROFILE BOX CARDS GRID --}}
    <table class="cards-table">
        <tr>
            <td class="metric-card">
                <div class="card-label">Total Shares Pool</div>
                <div class="card-val">{{ $currency }} {{ number_format($totalSharesPool, 2) }}</div>
            </td>
            <td class="metric-card">
                <div class="card-label">Total Insurance Fund</div>
                <div class="card-val">{{ $currency }} {{ number_format($totalInsurancePool, 2) }}</div>
            </td>
            <td class="metric-card" style="border-left: 2px solid #4f46e5;">
                <div class="card-label" style="color: #4f46e5;">Combined Assets Position</div>
                <div class="card-val" style="color: #4f46e5;">{{ $currency }} {{ number_format($totalCombinedValue, 2) }}</div>
            </td>
        </tr>
    </table>

            {{-- TABLE SECTOR 1: DETAILED CHRONOLOGICAL CAPITAL INFLOW MARGINS --}}
    <div>
        <h3 style="font-size: 11px; text-transform: uppercase; color: #0f172a; margin-bottom: 8px; font-weight: 800;">
            Section I: Capital Inflows & Chronological Savings Ledger
        </h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 100px;">Posting Date</th>
                    <th style="width: 150px;">Member Profile Details</th>
                    <th style="width: 130px;">Account Fund Partition</th>
                    <th>Description Memo Remarks</th>
                    <th style="width: 110px; text-align: right;">Debit Outflow (-)</th>
                    <th style="width: 110px; text-align: right;">Credit Inflow (+)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contributions as $item)
                    @php
                        $memberName = $item->borrower ? ($item->borrower->firstname . ' ' . $item->borrower->lastname) : 'N/A';
                        $dateString = $item->created_at ? $item->created_at->format('d M Y') : 'N/A';
                        
                        // 🟢 EXTRACT GRANULAR DYNAMIC PERIOD ALLOCATIONS FROM THE SUB-LEDGERS
                        // This prevents lumpsum grouping by looking up the actual month allocations
                        $sharesEntries = \DB::table('share_ledgers')->where('contribution_id', $item->id)->get();
                        $insuranceEntries = \DB::table('insurance_ledgers')->where('contribution_id', $item->id)->get();
                    @endphp

                    {{-- Chronological Shares Rows --}}
                    @foreach($sharesEntries as $shareRow)
                        <tr>
                            <td class="font-mono" style="color: #64748b;">{{ $dateString }}</td>
                            <td style="font-weight: bold; color: #0f172a;">{{ $memberName }}</td>
                            <td><span class="badge" style="color: #047857; background: #ecfdf5;">INVESTMENT SHARES</span></td>
                            {{-- Prints the customized monthly description created by your engine service --}}
                            <td style="color: #334155;">{{ $shareRow->description }}</td>
                            <td class="font-mono" style="text-align: right; color: #94a3b8;">0.00</td>
                            <td class="font-mono text-green" style="text-align: right;">+ {{ number_format($shareRow->credit ?? $shareRow->amount, 2) }}</td>
                        </tr>
                    @endforeach

                    {{-- Chronological Welfare/Insurance Rows --}}
                    @foreach($insuranceEntries as $insRow)
                        <tr>
                            <td class="font-mono" style="color: #64748b;">{{ $dateString }}</td>
                            <td style="font-weight: bold; color: #0f172a;">{{ $memberName }}</td>
                            <td><span class="badge" style="color: #0369a1; background: #f0f9ff;">WELFARE POOL</span></td>
                            {{-- Prints the customized monthly description created by your engine service --}}
                            <td style="color: #334155;">{{ $insRow->description }}</td>
                            <td class="font-mono" style="text-align: right; color: #94a3b8;">0.00</td>
                            <td class="font-mono text-green" style="text-align: right;">+ {{ number_format($insRow->credit ?? $insRow->amount, 2) }}</td>
                        </tr>
                    @endforeach

                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #94a3b8; padding: 30px; font-style: italic;">No ledger transactions posted to disk storage options yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

        {{-- TABLE SECTOR 2: CREDIT LINE EXTENSIONS (LOANS APPLIED) --}}
    <div style="margin-top: 35px; border-top: 1px dashed #cbd5e1; pt-4">
        <h3 style="font-size: 11px; text-transform: uppercase; color: #0f172a; margin-bottom: 8px; font-weight: 800;">
            Section II: Credit Extensions & Loan Applications Status Log
        </h3>
        <table class="data-table">
            <thead>
                <tr style="background: #f8fafc;">
                    <th style="width: 110px;">Application Date</th>
                    <th style="width: 140px;">Principal Request</th>
                    <th style="width: 140px;">Current Loan Balance</th>
                    <th>Purpose Statement Memo Remarks</th>
                    <th style="width: 120px;">Approval State</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans ?? [] as $loan)
                    <tr>
                        <td class="font-mono" style="color: #64748b;">{{ $loan->loan_date ?? 'N/A' }}</td>
                        <td class="font-mono text-slate-800" style="font-weight: bold;">{{ $currency }} {{ number_format($loan->amount, 2) }}</td>
                        <td class="font-mono text-indigo-600" style="font-weight: bold;">{{ $currency }} {{ number_format($loan->balance, 2) }}</td>
                        <td style="color: #475569;">{{ $loan->purpose_memo ?? 'N/A' }}</td>
                        <td>
                            <span class="badge" style="text-transform: uppercase; font-size: 8px; font-weight: black;
                                {{ $loan->application_status === 'approved' ? 'color: #047857; background: #ecfdf5;' : 'color: #b45309; background: #fffbeb;' }}">
                                {{ $loan->application_status ?? 'Pending' }} ({{ $loan->loan_status ?? 'Unreleased' }})
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: #94a3b8; padding: 15px; font-style: italic;">No loan applications submitted under this account profile.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- TABLE SECTOR 3: DEBT SERVICING RECOVERIES (REPAYMENTS DETAILS) --}}
    <div style="margin-top: 35px; border-top: 1px dashed #cbd5e1; pt-4">
        <h3 style="font-size: 11px; text-transform: uppercase; color: #0f172a; margin-bottom: 8px; font-weight: 800;">
            Section III: Amortized Loan Repayments & Liquidation Details
        </h3>
        <table class="data-table">
            <thead>
                <tr style="background: #f8fafc;">
                    <th style="width: 110px;">Payment Date</th>
                    <th style="width: 140px;">Receipt Number</th>
                    <th>Payment Allocation Context Remarks</th>
                    <th style="width: 140px; text-align: right;">Principal Paid (+)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($repayments ?? [] as $repayment)
                    <tr>
                        <td class="font-mono" style="color: #64748b;">{{ $repayment->payment_date ?? 'N/A' }}</td>
                        <td class="font-mono" style="font-weight: bold; color: #0f172a;">#{{ $repayment->receipt_no ?? 'N/A' }}</td>
                        <td style="color: #475569;">Settled cash recovery allocation for open credit reference lines.</td>
                        <td class="font-mono text-green" style="text-align: right; font-weight: bold;">+ {{ number_format($repayment->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center; color: #94a3b8; padding: 15px; font-style: italic;">No loan repayment transaction structures cleared on this account yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- TABLE SECTOR 4: SOCIAL WELFARE RELIEF DISBURSEMENTS --}}
    <div style="margin-top: 35px; border-top: 1px dashed #cbd5e1; pt-4">
        <h3 style="font-size: 11px; text-transform: uppercase; color: #0f172a; margin-bottom: 8px; font-weight: 800;">
            Section IV: Social Welfare Insurance Claims & Outflows Log
        </h3>
        <table class="data-table">
            <thead>
                <tr style="background: #f8fafc;">
                    <th style="width: 110px;">Filing Date</th>
                    <th>Incident Categorization Description Remarks</th>
                    <th style="width: 140px;">Claim Status</th>
                    <th style="width: 140px; text-align: right;">Disbursed Outflow (-)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($welfareClaims ?? [] as $claim)
                    <tr>
                        <td class="font-mono" style="color: #64748b;">{{ $claim->created_at ? $claim->created_at->format('Y-m-d') : 'N/A' }}</td>
                        <td style="color: #334155; font-weight: font-medium;">{{ $claim->description ?? 'Welfare Event File' }}</td>
                        <td>
                            <span class="badge" style="text-transform: uppercase; font-size: 8px; font-weight: bold;
                                {{ $claim->status === 'approved' ? 'color: #047857; background: #ecfdf5;' : 'color: #b91c1c; background: #fef2f2;' }}">
                                {{ $claim->status ?? 'Pending' }}
                            </span>
                        </td>
                        <td class="font-mono" style="text-align: right; color: #b91c1c; font-weight: bold;">
                            - {{ number_format($claim->amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center; color: #94a3b8; padding: 15px; font-style: italic;">No corporate welfare emergency claims or relief grants filed by this member.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>



    {{-- SILENT BACKGROUND EXPORTER GATE DISPATCHER --}}
<script>
function downloadPdfSilently() {
    // 1. Point to your exact Laravel PDF route endpoint link URL
    const pdfRouteUrl = "{{ route('contributions.export.pdf') }}";
    
    // 2. Create an invisible background frame container element
    const backgroundWorkerFrame = document.createElement('iframe');
    
    // 3. Configure styles to ensure it remains hidden from view rails
    backgroundWorkerFrame.style.display = 'none';
    backgroundWorkerFrame.src = pdfRouteUrl;
    
    // 4. Append to document, trigger silent download handshake, and prune memory
    document.body.appendChild(backgroundWorkerFrame);
    
    backgroundWorkerFrame.onload = function() {
        setTimeout(() => {
            document.body.removeChild(backgroundWorkerFrame);
        }, 1000);
    };
}
</script>
</body>
</html>
