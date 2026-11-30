@extends('layouts.erp')

@section('title', 'Record Malipo Repayment Installment')

@section('content')
<div class="space-y-6 max-w-2xl mx-auto mt-2 animate-fadeIn">

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Fomu ya Malipo ya Deni (Repayments Entry)</h2>
            <p class="text-xs text-gray-500 mt-0.5">Capture incoming loan clearance installments. Committing updates reconciles your master cash book vault natively [source: 2].</p>
        </div>
        <a href="{{ route('deni.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs font-sans shrink-0">
            ← Return to Register
        </a>
    </div>

    <!-- 💵 INTERACTIVE TRANS-ACTION FORM CONTAINER CARD -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-slate-900 text-white border-b">
            <h3 class="font-black text-white text-xs uppercase tracking-wider">Part I: Malipo Transaction Particulars & Reference Codes</h3>
        </div>

        <div class="p-6">
            <form method="POST" action="{{ route('deni.malipo.store') }}" class="space-y-4 font-semibold text-xs text-gray-700 font-sans">
                @csrf

                <!-- Dropdown selector querying active running debts files models -->
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Select Active Outstanding Deni Profile File *</label>
                    <select name="deni_id" id="deniSelect" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-gray-50 font-bold focus:ring-1 focus:ring-blue-500 text-gray-800 shadow-3xs transition">
                        <option value="" disabled selected>-- Click to scan profiles carrying outstanding credit debt tracking --</option>
                        @foreach($activeLoans as $loan)
                            <option value="{{ $loan->id }}" data-balance="{{ $loan->outstanding_balance }}">
                                🧾 #DENI-{{ $loan->id }} | 👤 {{ $loan->member->firstname }} {{ $loan->member->lastname }} (Outstanding Core Liability: KES {{ number_format($loan->outstanding_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 🚨 LIVE JS AUTOMATED RUNNING BALANCE ASSISTANCE FIELD -->
                <div id="balanceBanner" class="p-3.5 bg-emerald-50 border border-emerald-100 text-emerald-900 rounded-xl text-[11px] leading-relaxed hidden transition">
                    <span class="font-black uppercase tracking-wider text-emerald-700 block mb-0.5">📊 Verified Liability Ledger Standing</span>
                    This profile holds a net running outstanding debt profile balance of <strong class="font-mono text-emerald-800 bg-emerald-100 px-1.5 py-0.5 rounded text-xs font-black" id="balanceDisplay">KES 0.00</strong>. Incoming cash volumes posted will reduce this liability on disk.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Installment Amount Paid (KES) *</label>
                        <input type="number" name="amount_paid" id="amountPaidInput" step="0.01" min="1" required placeholder="e.g. 2500" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Disbursement / Receipt Channel Method *</label>
                        <select name="malipo_channel" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 text-gray-800 shadow-3xs">
                            <option value="mpesa" selected>🟢 Safaricom M-PESA Mobile Transfer Network</option>
                            <option value="bank_wire">🏦 Corporate Bank Wire Transfer Clearing House</option>
                            <option value="cash">💵 Physical Cash Box Handover Drawer</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Transaction Reference Code (M-PESA / CHEQUE / SLIP) *</label>
                    <input type="text" name="transaction_reference_code" required placeholder="e.g. QWG82NJZ0X / CHQ-9902" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold uppercase focus:ring-1 focus:ring-blue-500 placeholder-gray-300 shadow-3xs text-gray-800">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Filing Payment Date *</label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Official Payment Remarks Summary</label>
                    <textarea name="particulars_notes" rows="3" placeholder="Paste structural mobile receipt verification codes details, cheque clearing notes, or bookkeeping sub-ledger handover notes summary parameters here..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium leading-normal bg-white focus:ring-1 focus:ring-blue-500 shadow-inner placeholder-gray-300"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 text-xs font-bold">
                    <a href="{{ route('deni.index') }}" class="px-4 py-2.5 border border-gray-300 text-gray-500 rounded-xl hover:bg-gray-50 font-bold transition shadow-3xs">
                        Abort Collection
                    </a>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 text-white rounded-xl shadow hover:bg-emerald-700 uppercase tracking-wide transition font-black">
                        💵 Commit Malipo Installment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- ⚙️ CLIENT-SIDE RECONCILIATION DATA VIEW UTILITIES -->
<!-- ========================================================================== -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const deniSelect = document.getElementById('deniSelect');
        const balanceBanner = document.getElementById('balanceBanner');
        const balanceDisplay = document.getElementById('balanceDisplay');
        const amountPaidInput = document.getElementById('amountPaidInput');

        deniSelect.addEventListener('change', function() {
            const selectedOption = deniSelect.options[deniSelect.selectedIndex];
            
            if (selectedOption && selectedOption.value !== "") {
                const runningDebtVal = parseFloat(selectedOption.getAttribute('data-balance')) || 0;
                
                balanceDisplay.textContent = 'KES ' + runningDebtVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                balanceBanner.classList.remove('hidden');
                
                // Prefill input fields dynamically to support fast administrative checkouts
                amountPaidInput.max = runningDebtVal;
                amountPaidInput.placeholder = "Max Clear: " + runningDebtVal;
            } else {
                balanceBanner.classList.add('hidden');
            }
        });
    });
</script>
@endsection

