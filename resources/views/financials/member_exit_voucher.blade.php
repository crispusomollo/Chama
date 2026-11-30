@extends('layouts.erp')

@section('title', 'Membership Deactivation Authorization Voucher')

@section('content')
<div class="space-y-6 max-w-6xl mx-auto mt-2">

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100 print:hidden animate-fadeIn">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Statutory Accounts Liquidation & Clearance Voucher</h2>
            <p class="text-xs text-gray-500 mt-0.5">Authorized administrative workspace to verify double-entry sub-ledger balances and authorize formal corporate termination.</p>
        </div>
        <a href="{{ route('borrowers.master_register') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs">
            ← Abort and Return to Register
        </a>
    </div>

    <!-- 👤 INDIVIDUAL PARTICIPANT PROFILE RESUME BIOGRAPHICAL CARD -->
    <div class="bg-slate-900 text-white rounded-xl p-5 shadow border border-slate-800 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="space-y-1">
            <span class="text-[9px] font-black tracking-widest text-red-400 uppercase">Target Membership Account Profile</span>
            <h3 class="text-base font-black text-white tracking-tight">👤 {{ $member->firstname }} {{ $member->lastname }}</h3>
            <div class="flex flex-wrap items-center gap-x-3 text-[10px] text-slate-400 font-mono font-medium">
                <div>PIN/ID: {{ $member->tax_id ?? 'N/A' }}</div>
                <div>•</div>
                <div>Joined: {{ $member->registration_date ? \Carbon\Carbon::parse($member->registration_date)->format('d M Y') : $member->created_at->format('d M Y') }}</div>
            </div>
        </div>
        <div class="bg-slate-800 border border-slate-700 rounded-lg px-3 py-1.5 font-mono text-center text-xs">
            <span class="block text-[8px] font-bold text-slate-400 uppercase tracking-wider">Operational Standing</span>
            <span class="font-black text-red-400 uppercase tracking-wide animate-pulse">PENDING LIQUIDATION</span>
        </div>
    </div>

    <!-- 📊 REFACTORED COMPREHENSIVE FINANCIAL POSITION BALANCES GRIDS OVERVIEW -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <!-- Asset Base Metric Box -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-emerald-500">
            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Gross Cumulative Savings</span>
            <h2 class="text-base font-mono font-black text-slate-800 mt-1">KES {{ number_format($grossSharesAccumulated, 2) }}</h2>
            <span class="text-[9px] text-gray-400 mt-1 block">Lifetime historical deposits trace</span>
        </div>

        <!-- Eligible Savings Base Box -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-blue-500">
            @php 
                $activeRule = \App\Services\RuleService::current();
                $refundPercentage = $activeRule ? (float) $activeRule->exit_refund_percentage : 70.00;
            @endphp
            <span class="text-[10px] text-blue-900 font-bold uppercase tracking-wider">Eligible Refund Share ({{ $refundPercentage }}%)</span>
            <h2 class="text-base font-mono font-black text-blue-600 mt-1">KES {{ number_format($totalSharesWithdrawn, 2) }}</h2>
            <span class="text-[9px] text-gray-400 mt-1 block">Configured UI Policy constraint payout</span>
        </div>

        <!-- Retained Insurance Capital Box -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-amber-500">
            <span class="text-[10px] text-amber-900 font-bold uppercase tracking-wider">Retained Welfare Capital</span>
            <h2 class="text-base font-mono font-black text-amber-600 mt-1">KES {{ number_format($grossInsuranceAccumulated, 2) }}</h2>
            <span class="text-[9px] text-red-500 font-bold mt-1 block">🔒 100% Retained (Non-Refundable Policy)</span>
        </div>

        <!-- Extant Liabilities Deficit Box -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 border-l-4 border-red-500">
            <span class="text-[10px] text-red-900 font-bold uppercase tracking-wider">Extant Group Obligations</span>
            <h2 class="text-base font-mono font-black text-red-600 mt-1">KES {{ number_format($outstandingLoanOffset + $unpaidPenaltiesOffset, 2) }}</h2>
            <span class="text-[9px] text-gray-400 mt-1 block">Active running loans + accrued fines</span>
        </div>
    </div>


    <!-- ========================================================================== -->
    <!-- 📊 DOUBLE-ENTRY TRACKING LEDGER SUB-BALANCES MATRIX SPLIT -->
    <!-- ========================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-2">
        
        <!-- LEFT COLUMN: MEMBER SAVINGS ACCUMULATED CAPITAL POSITION ASSETS -->
        <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 bg-gray-50 border-b border-gray-100">
                    <h3 class="font-black text-emerald-950 text-xs uppercase tracking-wider">A. Authorized Share Sub-Ledger Asset Base</h3>
                </div>
                <div class="p-5 space-y-3.5 text-xs text-gray-600 font-semibold">
                    <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                        <span class="text-gray-400 font-medium">Cumulative Savings Share Deposits (Raw Balance)</span>
                        <span class="font-mono text-gray-800">KES {{ number_format($grossSharesAccumulated, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                        <span class="text-blue-900 font-bold">Dynamic Liquidation Policy Payout Scale Factor</span>
                        <span class="font-mono text-blue-700 bg-blue-50 px-2 py-0.5 border border-blue-200 rounded font-black text-[10px]">{{ $refundPercentage }}%</span>
                    </div>
                    <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                        <span class="text-gray-700 font-bold">Computed Net Refundable Share Capital Payout</span>
                        <span class="font-mono text-emerald-600 font-black">KES {{ number_format($totalSharesWithdrawn, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center text-red-500 font-bold">
                        <span>Retained Welfare Pool Premium (Non-Refundable Policy)</span>
                        <span class="font-mono">KES 0.00 <span class="text-[9px] text-gray-400 font-normal font-sans tracking-tight">(KES {{ number_format($grossInsuranceAccumulated, 2) }} Kept in Pool)</span></span>
                    </div>
                </div>
            </div>
            <!-- Symmetric Green Total Bar -->
            <div class="p-4 bg-emerald-50/20 border-t border-emerald-100/60 flex flex-row justify-between items-center font-black text-emerald-900 text-xs tracking-wider h-14">
                <span>GROSS ACCUMULATED LIQUIDATION ASSETS VALUE</span>
                <span class="font-mono text-sm text-emerald-700 font-black">KES {{ number_format($totalSharesWithdrawn, 2) }}</span>
            </div>
        </div>

        <!-- RIGHT COLUMN: OUTSTANDING LIABILITY OBLIGATIONS RECOVERY OFFSET -->
        <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 bg-gray-50 border-b border-gray-100">
                    <h3 class="font-black text-red-950 text-xs uppercase tracking-wider">B. Outstanding Credit Obligations Liability Recovery Offset</h3>
                </div>
                <div class="p-5 space-y-3.5 text-xs text-gray-600 font-semibold">
                    <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                        <span class="text-gray-400 font-medium">Outstanding Core Loan Principal Balances</span>
                        <span class="font-mono text-gray-800">KES {{ number_format($outstandingLoanOffset, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                        <span class="text-gray-400 font-medium">Accrued Unpaid Arrears Delinquency Fines</span>
                        <span class="font-mono text-gray-800">KES {{ number_format($unpaidPenaltiesOffset, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-2 border-b border-gray-50 text-gray-400 italic font-medium">
                        <span>Registration Enrollment Initiation Fee</span>
                        <span class="font-sans font-bold text-[10px] uppercase bg-gray-100 text-gray-500 border rounded px-1.5 py-0.5">Non-Refundable</span>
                    </div>
                    <div class="flex justify-between items-center font-bold text-slate-800">
                        <span>Collective Financial Obligations Ledger Debt</span>
                        <span class="font-mono text-red-600 font-black">KES {{ number_format($outstandingLoanOffset + $unpaidPenaltiesOffset, 2) }}</span>
                    </div>
                </div>
            </div>
            <!-- Symmetric Red Liabilities Total Bar -->
            <div class="p-4 bg-red-50/20 border-t border-red-100/60 flex flex-row justify-between items-center font-black text-red-900 text-xs tracking-wider h-14">
                <span>TOTAL ACCRUED OBLIGATIONS LIABILITY OFFSET</span>
                <span class="font-mono text-sm text-red-600 font-black">KES {{ number_format($outstandingLoanOffset + $unpaidPenaltiesOffset, 2) }}</span>
            </div>
        </div>

    </div>

    <!-- ========================================================================== -->
    <!-- CARD CONTAINER FOR FINAL TRANS-ACTION CONTROLS -->
    <!-- ========================================================================== -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden mt-6">
        <div class="p-4 bg-slate-900 text-white border-b">
            <h3 class="font-black text-white text-xs uppercase tracking-wider">Part III: Corporate Termination Authorization Execution</h3>
        </div>
        
        <div class="p-5">
            @php 
                $currentReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0; 
            @endphp
            
            <!-- 🚨 CRITICAL DEFICIT GUARDRAIL BANNER -->
            @if(isset($memberOwesDeficit) && $memberOwesDeficit > 0)
                <div class="p-4 bg-red-100 border-l-4 border-red-600 text-red-900 rounded-xl mb-4 text-xs font-semibold leading-relaxed shadow-3xs flex flex-col gap-1.5 animate-pulse">
                    <div class="flex items-center gap-1.5 font-black uppercase text-red-700 tracking-wide">
                        🛑 CRITICAL RECOVERY DEFICIT ROADBLOCK
                    </div>
                    <p>
                        Operation Aborted: This member cannot be cleared for exit. Their outstanding credit liabilities (KES {{ number_format($outstandingLoanOffset + $unpaidPenaltiesOffset, 2) }}) exceed their eligible shares refund base (KES {{ number_format($totalSharesWithdrawn, 2) }}).
                    </p>
                    <p class="font-black bg-red-200/60 p-2 rounded-lg border border-red-300 text-sm font-mono mt-0.5 max-w-md">
                        ⚠️ MEMBER OWES THE CHAMA: KES {{ number_format($memberOwesDeficit, 2) }}
                    </p>
                    <p class="text-[10px] font-medium text-red-600 italic">
                        Account termination is disabled until this deficit is manually cleared via a structural repayment or asset write-off authorization.
                    </p>
                </div>
            @endif

            <!-- ⚠️ RESERVES LIQUIDITY POOL BANNER -->
            @if($netCashRefunded > $currentReserveBalance && $memberOwesDeficit <= 0)
                <div class="p-4 bg-amber-100 border-l-4 border-amber-500 text-amber-900 rounded-xl mb-4 text-xs font-semibold leading-relaxed shadow-3xs">
                    ⚠️ RESERVES LIQUIDITY STOP ROADBLOCK: Calculated net cash refund payout (KES {{ number_format($netCashRefunded, 2) }}) exceeds currently available liquid cash pool inside the group funding vault reserve (KES {{ number_format($currentReserveBalance, 2) }}). Payout execution is disabled until capital liquidity balances are supplemented.
                </div>
            @endif


            <!-- FINAL DISBURSEMENT RECONCILIATION SUMMARY BOX -->
            @if($memberOwesDeficit <= 0)
                <div class="p-4 bg-emerald-50 border border-emerald-100 rounded-xl mb-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 text-xs font-bold text-gray-700">
                    <div>
                        <span class="text-[9px] font-bold text-gray-400 block uppercase">Net Liquid Checkout Settlement Payout</span>
                        <p class="text-xs font-medium text-gray-500 mt-0.5">Calculated as: Eligible Share Refund Pool minus total outstanding credit obligations.</p>
                    </div>
                    <div class="text-right font-mono text-xl font-black text-emerald-600">
                        KES {{ number_format($netCashRefunded, 2) }}
                    </div>
                </div>
            @endif

            <!-- TRANSACTION SUBMISSION FORM BLOCK -->
            <form method="POST" action="{{ route('borrowers.exit.confirm', $member->id) }}" class="space-y-4 font-semibold text-xs text-gray-700">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Disbursement Reserve Channel Method *</label>
                        <!-- 🚀 HARD LOCK CONTROL: Disabled automatically on liquidation gap or account recovery deficit -->
                        <select name="payout_channel" required {{ ($netCashRefunded > $currentReserveBalance || $memberOwesDeficit > 0) ? 'disabled' : '' }} class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 text-gray-700 shadow-3xs">
                            <option value="MPESA">🟢 Safaricom M-PESA Corporate Disbursement Channel</option>
                            <option value="BANK_WIRE">🏦 EFT Corporate Bank Wire Transfer Clearing House</option>
                            <option value="CASH_VOUCHER">💵 Cash Drawer Handover Settlement Slip</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Payout Reference Transaction Code *</label>
                        <!-- 🚀 HARD LOCK CONTROL: Disabled automatically on liquidation gap or account recovery deficit -->
                        <input type="text" name="transaction_code" required {{ ($netCashRefunded > $currentReserveBalance || $memberOwesDeficit > 0) ? 'disabled' : '' }} placeholder="e.g. QWG48NJZ9K / CHQ-8820" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold uppercase focus:ring-1 focus:ring-blue-500 placeholder-gray-300 shadow-3xs">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Official Board Payout Resolution Minutes Extract *</label>
                    <!-- 🚀 HARD LOCK CONTROL: Disabled automatically on liquidation gap or account recovery deficit -->
                    <textarea name="exit_reason_minutes" rows="3" required {{ ($netCashRefunded > $currentReserveBalance || $memberOwesDeficit > 0) ? 'disabled' : '' }} placeholder="Paste explicit text extract or general resolutions parameters from the committee meeting authorizing this profile account liquidation request..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium leading-normal bg-white focus:ring-1 focus:ring-blue-500 shadow-inner"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 text-xs font-bold border-t border-gray-50">
                    <a href="{{ route('borrowers.master_register') }}" class="px-4 py-2.5 border border-gray-300 text-gray-500 rounded-xl hover:bg-gray-50 font-bold transition shadow-3xs">
                        Cancel Processing
                    </a>
                    <!-- 🚀 ADMINISTRATIVE SHIELD BUTTON: Locked instantly when deficit or liquidity barriers are present -->
                    <button type="submit" 
                        {{ ($netCashRefunded > $currentReserveBalance || $memberOwesDeficit > 0) ? 'disabled' : '' }}
                        class="px-5 py-2.5 bg-red-600 text-white rounded-xl shadow-xs hover:bg-red-700 disabled:opacity-30 disabled:bg-gray-200 disabled:text-gray-400 disabled:border-gray-300 disabled:cursor-not-allowed font-black uppercase tracking-wide transition duration-150">
                        🛑 Authorize Account Liquidation & Permanent Exit
                    </button>
                </div>
            </form>
        </div>
    </div>

</div> <!-- Closes space-y-6 parent container wrapper safely -->
@endsection
