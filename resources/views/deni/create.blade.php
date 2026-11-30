@extends('layouts.erp')

@section('title', 'Draft Fresh Deni Application')

@section('content')
<div class="space-y-6 max-w-2xl mx-auto mt-2 animate-fadeIn">

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Fomu ya Maombi ya Deni (Loan Intake)</h2>
            <p class="text-xs text-gray-500 mt-0.5">Draft a new micro-credit profile line. The system automatically enforces the 3x savings parameter security cap [source: 2].</p>
        </div>
        <a href="{{ route('deni.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs font-sans shrink-0">
            ← Return to Register
        </a>
    </div>

    <!-- 📝 INTERACTIVE TRANS-ACTION FORM CONTAINER CARD -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-slate-900 text-white border-b">
            <h3 class="font-black text-white text-xs uppercase tracking-wider">Part I: Borrower Particulars & Multiplier Qualification Vetting</h3>
        </div>

        <div class="p-6">
            <!-- Back-end server flash alert indicators handling blocks -->
            @if(session('error'))
                <div class="p-4 bg-red-100 border-l-4 border-red-500 text-red-800 rounded-xl shadow-3xs text-xs font-bold mb-4 font-sans leading-normal">
                    🛑 {{ session('error') }}
                </div>
            @endif

            <form method="POST" action="{{ route('deni.store') }}" class="space-y-4 font-semibold text-xs text-gray-700 font-sans">
                @csrf

                <!-- Dropdown selector mapping out active members roster dictionary data markers -->
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Select Target Chama Member Beneficiary *</label>
                    <select name="borrower_id" id="borrowerSelect" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-gray-50 font-bold focus:ring-1 focus:ring-blue-500 text-gray-800 shadow-3xs transition">
                        <option value="" disabled selected>-- Click to scan registered member files profiles --</option>
                        @foreach($members as $m)
                            <option value="{{ $m['id'] }}" data-limit="{{ $m['max_borrowing_limit'] }}">
                                👤 {{ $m['firstname'] }} {{ $m['lastname'] }} (PIN/ID: {{ $m['tax_id'] ?? 'N/A' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 🚨 LIVE JS AUTOMATED QUALIFICATION CAPACITY DISK MARKER INDICATOR BANNER -->
                <div id="limitBanner" class="p-3.5 bg-blue-50 border border-blue-100 text-blue-900 rounded-xl text-[11px] leading-relaxed hidden transition">
                    <span class="font-black uppercase tracking-wider text-blue-700 block mb-0.5">💡 System Credit Qualification Limit</span>
                    This member's eligible pro-rata borrowing capability cap stands at <strong class="font-mono text-blue-800 bg-blue-100 px-1.5 py-0.5 rounded text-xs font-black" id="limitDisplay">KES 0.00</strong> based on their accumulated net savings portfolio weight scaled against the active group **3x loan multiplier rule**.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Requested Principal Amount (KES) *</label>
                        <input type="number" name="amount_requested" id="amountInput" step="0.01" min="1" required placeholder="e.g. 15000" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Repayment Amortization Duration *</label>
                        <select name="repayment_period_months" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 text-gray-800 shadow-3xs">
                            <option value="1">1 Kalenda Month (Short-Term Facility)</option>
                            <option value="3">3 Kalenda Months (Standard Micro-Credit)</option>
                            <option value="6">6 Kalenda Months (Mid-Term Capital Boost)</option>
                            <option value="12">12 Kalenda Months (Maximum Term Limit Rule)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Official Application Registration Filing Date *</label>
                    <input type="date" name="application_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Credit Assessment Officer Review Statements Notes</label>
                    <textarea name="credit_officer_notes" rows="3" placeholder="Log any physical asset security parameters check confirmations notes or committee tracking statements particulars here..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium leading-normal bg-white focus:ring-1 focus:ring-blue-500 shadow-inner placeholder-gray-300"></textarea>
                </div>

                <!-- 🚨 FRONTEND EXCEPTION ROADBLOCK BAR -->
                <div id="errorBanner" class="p-3.5 bg-red-100 border-l-4 border-red-600 text-red-900 rounded-xl font-bold text-[11px] leading-relaxed hidden animate-pulse">
                    🛑 WARNING COMPLIANCE OVERRIDE BLOCK: The configured requested financial volume parameter exceeds this member's statutory maximum limit cap. Please decrease request parameters to execute form submission operations.
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 text-xs font-bold">
                    <a href="{{ route('deni.index') }}" class="px-4 py-2.5 border border-gray-300 text-gray-500 rounded-xl hover:bg-gray-50 font-bold transition shadow-3xs">
                        Cancel Application
                    </a>
                    <button type="submit" id="submitBtn" class="px-5 py-2.5 bg-slate-900 text-white rounded-xl shadow hover:bg-black uppercase tracking-wide transition font-black">
                        💾 Submit Credit Profile Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- ⚙️ ASYNCHRONOUS FRONT-END CLIENT SECURITY RULE VALIDATOR SCRIPT -->
<!-- ========================================================================== -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const borrowerSelect = document.getElementById('borrowerSelect');
        const amountInput = document.getElementById('amountInput');
        const limitBanner = document.getElementById('limitBanner');
        const limitDisplay = document.getElementById('limitDisplay');
        const errorBanner = document.getElementById('errorBanner');
        const submitBtn = document.getElementById('submitBtn');

        let maxLimit = 0;

        function runSecurityVettingCheck() {
            const selectedOption = borrowerSelect.options[borrowerSelect.selectedIndex];
            
            if (selectedOption && selectedOption.value !== "") {
                // Read the dynamic pre-calculated parameter total from data attributes
                maxLimit = parseFloat(selectedOption.getAttribute('data-limit')) || 0;
                
                limitDisplay.textContent = 'KES ' + maxLimit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                limitBanner.classList.remove('hidden');
                
                evaluateVolumeThreshold();
            } else {
                limitBanner.classList.add('hidden');
                errorBanner.classList.add('hidden');
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-30', 'cursor-not-allowed', 'bg-gray-300');
                submitBtn.classList.add('bg-slate-900', 'hover:bg-black');
            }
        }

        function evaluateVolumeThreshold() {
            const requestedVal = parseFloat(amountInput.value) || 0;

            if (borrowerSelect.value !== "" && requestedVal > maxLimit) {
                errorBanner.classList.remove('hidden');
                submitBtn.disabled = true;
                
                // Switch interface rendering styles to lock administrative inputs mechanisms
                submitBtn.classList.remove('bg-slate-900', 'hover:bg-black');
                submitBtn.classList.add('bg-gray-300', 'text-gray-400', 'opacity-30', 'cursor-not-allowed');
            } else {
                errorBanner.classList.add('hidden');
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-300', 'text-gray-400', 'opacity-30', 'cursor-not-allowed');
                submitBtn.classList.add('bg-slate-900', 'hover:bg-black');
            }
        }
        borrowerSelect.addEventListener('change', runSecurityVettingCheck);
        amountInput.addEventListener('input', evaluateVolumeThreshold);
    });
    
</script>

@endsection

