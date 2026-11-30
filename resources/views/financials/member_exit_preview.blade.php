@extends('layouts.erp')

@section('title', 'Confirm Membership Termination Settlement')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
        <h2 class="text-base font-bold text-gray-800 border-b pb-2">Terminating Membership Account Profile</h2>
        <div class="grid grid-cols-2 gap-4 text-xs font-semibold text-gray-700 mt-3">
            <div><span class="text-gray-400 block uppercase text-[9px]">Participant Name</span><span class="text-sm font-black text-gray-900">👤 {{ $member->full_name }}</span></div>
            <div><span class="text-gray-400 block uppercase text-[9px]">National ID / PIN</span><span class="font-mono text-gray-800">{{ $member->tax_id ?? 'N/A' }}</span></div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-slate-900 text-white font-bold text-xs uppercase tracking-wider">
            Fintech Account Liquidation Balance Sheet Statement
        </div>

        <div class="p-5 space-y-4 text-xs font-semibold text-gray-700">
            <div class="divide-y divide-gray-100 border rounded-xl overflow-hidden bg-white">
                <div class="p-3.5 flex justify-between">
                    <span>Gross Investment Shares Accumulated Savings:</span>
                    <span class="text-green-600 font-mono">+ KES {{ number_format($totalSharesWithdrawn, 2) }}</span>
                </div>
                <div class="p-3.5 flex justify-between">
                    <span>Welfare Pool Insurance Fractions Base:</span>
                    <span class="text-blue-600 font-mono">+ KES {{ number_format($totalInsuranceWithdrawn, 2) }}</span>
                </div>
                <div class="p-3.5 flex justify-between bg-red-50/30 text-red-900">
                    <span>Outstanding Active Loan Principal Debt Burden:</span>
                    <span class="text-red-600 font-mono">- KES {{ number_format($outstandingLoanOffset, 2) }}</span>
                </div>
                <div class="p-3.5 flex justify-between bg-red-50/30 text-red-900">
                    <span>Accumulated Unpaid Delinquent Fine Penalties:</span>
                    <span class="text-red-600 font-mono">- KES {{ number_format($unpaidPenaltiesOffset, 2) }}</span>
                </div>
                <div class="p-4 flex justify-between bg-slate-50 text-sm font-black text-slate-900 border-t-2">
                    <span>NET CASH REFUND CHEKOUT PAYOUT AMOUNT:</span>
                    <span class="text-green-600 font-mono">KES {{ number_format($netCashRefunded, 2) }}</span>
                </div>
            </div>

            <!-- TERMINATION INVOCATION FORM ROW -->
            <form method="POST" action="{{ route('borrowers.exit.confirm', $member->id) }}" class="space-y-4 pt-3 border-t">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Vault Payout Channel Method *</label>
                        <select name="payout_channel" required class="w-full text-xs p-2 border border-gray-300 rounded-lg bg-gray-50 font-bold">
                            <option value="MPESA">🟢 Safaricom M-PESA Corporate Disbursment</option>
                            <option value="BANK_WIRE">🏦 EFT Corporate Bank Wire Transfer Clearing</option>
                            <option value="CASH_VOUCHER"> Cash Drawer Handover Voucher</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Official Board Resolution General Minutes *</label>
                    <textarea name="exit_reason_minutes" rows="3" required placeholder="Paste explicit board resolution statement text minutes supporting this liquidation request closure..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium shadow-inner bg-white"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 text-xs font-bold">
                    <a href="{{ route('borrowers.master_register') }}" class="px-4 py-2 border rounded-lg text-gray-500">Abort Execution</a>
                    <button type="submit" onclick="return confirm('⚠️ CRITICAL SYSTEM INTERVENE WARNING: Clicking confirm terminates this account profile permanently and writes matching offset entries. Proceed?')" class="px-5 py-2 bg-red-600 text-white rounded-lg shadow-sm hover:bg-red-700">
                        🛑 Finalize Account Liquidation & Exit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

