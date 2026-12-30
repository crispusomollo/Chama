@extends('layouts.erp')

@section('title', 'Loans Management')

@section('content')

    {{-- 🔥 FIXED STICKY HEADER RIBBON: Pinned directly at the top of the hub view bounds --}}
    <div class="sticky top-0 z-30 bg-gray-100 pt-1 pb-2 shadow-3xs">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    Loan Portfolio Lifecycles Workspace
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Vet incoming application queues, manage delinquent collections, analyze default aging buckets, and audit recovery history.
                </p>
            </div>
            <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg">
                Active Portfolio Risk Index: SECURE
            </div>
        </div>
    </div>

        

        <!-- FIXED MASTER CONTAINER HOOK -->
        <div x-data="{ 
            tab: sessionStorage.getItem('activeLoanTab') || 'applications', 
            openCreate: false,
            switchTab(tabName) {
                this.tab = tabName;
                sessionStorage.setItem('activeLoanTab', tabName);
            }
        }" class="space-y-6">




            <!-- ========================================== -->
            <!-- 🧭 1. REFACTORED HIGH-FIT HORIZONTAL TABS CONTROLS NAVIGATION -->
            <!-- ========================================== -->
            <div class="flex items-center gap-1.5 border-b border-gray-200 pb-2 text-xs font-semibold mt-4 print:hidden overflow-x-auto">
        
                <!-- Tab 1 -->
                <button @click="switchTab('create_application')"
                    :class="tab === 'create_application' ? 'bg-blue-600 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all whitespace-nowrap">
                    ➕ New Application
                </button>

                <!-- Tab 2 -->
                <button @click="switchTab('applications')"
                    :class="tab === 'applications' ? 'bg-slate-800 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <span>📋 Applications Queue </span>
                    <span class="bg-blue-100 text-blue-700 font-bold px-1.5 py-0.5 rounded-full text-[10px]">
                        {{ $applications->where('application_status', 'pending')->count() }}
                    </span>
                </button>

                <!-- Tab 3 -->
                <button @click="switchTab('review')"
                    :class="tab === 'review' ? 'bg-indigo-600 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <span>⚖️ Review Queue</span>
                    <span class="bg-indigo-100 text-indigo-700 font-bold px-1.5 py-0.5 rounded-full text-[10px]">
                        {{ $reviewQueue->count() }}
                    </span>
                </button>

                <!-- Tab 4 -->
                <button @click="switchTab('active')"
                    :class="tab === 'active' ? 'bg-green-600 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <span>🟢 Active Loans</span>
                    <span class="bg-green-100 text-green-700 font-bold px-1.5 py-0.5 rounded-full text-[10px]">
                        {{ $activeLoans->count() }}
                    </span>
                </button>

                <!-- Tab 5: Overdue -->
                <button @click="switchTab('overdue')"
                    :class="tab === 'overdue' ? 'bg-red-600 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <span>⚠️ Overdue Loans</span>
                    <span class="bg-red-100 text-red-700 font-bold px-1.5 py-0.5 rounded-full text-[10px]">
                        {{ $overdueLoans->total() }}
                    </span>
                </button>

                <!-- Tab 6: Cancelled / Reversed -->
                <button @click="switchTab('cancelled')"
                    :class="tab === 'cancelled' ? 'bg-slate-900 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <span>🛑 Cancelled / Reversed</span>
                    <span class="bg-red-100 text-red-700 font-bold px-1.5 py-0.5 rounded-full text-[10px]">
                        {{ $cancelledLoans->total() }}
                    </span>
                </button>


                <!-- Tab 7: Completed -->
                <button @click="switchTab('completed')"
                    :class="tab === 'completed' ? 'bg-gray-600 text-white shadow-xs font-bold' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-2.5 py-2 rounded-xl transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <span>✅ Completed Loans</span>
                    <span class="bg-gray-100 text-gray-700 font-bold px-1.5 py-0.5 rounded-full text-[10px]">
                        {{ $completedLoans->total() }}
                    </span>
                </button>


            </div>



    <!-- ========================================== -->
    <!-- 💻 2. MULTI-STAGE MAIN ACTIONS PANEL WRAPPER -->
    <!-- ========================================== -->
    <div class="mt-4">

        <!-- ========================================== -->
        <!-- ➕ VIEW STAGE: DRAFT NEW APPLICATION WORKSPACE -->
        <!-- ========================================== -->
        <div x-show="tab === 'create_application'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
                        <!-- LEFT AREA: THE APPLICATION FORM WITH SEARCH LOOKUP -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                <div class="p-4 bg-gray-50/80 border-b flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Draft New Loan Application</h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">Filter profiles, enter loan sizes parameters, and submit for risk compliance processing.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('loans.store') }}" class="p-5 space-y-4">
                    @csrf

                    <!-- ========================================== -->
                    <!-- 🚀 UPDATED: ALPINE SEARCH CHANNELS WORKSPACE -->
                    <!-- ========================================== -->
                    <div x-data="{ 
                        searchQuery: '', 
                        selectedId: '', 
                        openDropdown: false,
                        selectMember(id, name, maxLimit, hasActiveLoan) {
                            this.selectedId = id;
                            this.searchQuery = name;
                            this.openDropdown = false;
                            
                            // 🚀 DISPATCH MULTI-STAGE EVENTS: Inform listeners of both capacity and ongoing liabilities
                            window.dispatchEvent(new CustomEvent('loan-multiplier-sync', { 
                                detail: { limit: maxLimit, hasActive: hasActiveLoan } 
                            }));
                        }
                    }" class="relative">

    
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Target Chama Member Profile *</label>
    
                    <div class="relative">
                        <input 
                            type="text" 
                            x-model="searchQuery" 
                            @input="openDropdown = true"
                            @focus="openDropdown = true"
                            @click.away="openDropdown = false"
                            autocomplete="off"
                            placeholder="🔍 Type Member Name or Phone to filter profiles instantly..." 
                            class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 focus:border-blue-500 shadow-3xs"
                        >
                        <input type="hidden" name="borrower_id" :value="selectedId" required>
                    </div>

                    <!-- Autocomplete Dropdown Panel -->
                    <div 
                        x-show="openDropdown && searchQuery.length > 0" 
                        x-cloak
                        class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-56 overflow-y-auto"
                    >
                        <div class="flex flex-col w-full">
                            <template x-for="item in window.chamaBorrowersList.filter(b => 
                                b.borrower_status === 'active' && (
                                    (b.name && b.name.toLowerCase().includes(searchQuery.toLowerCase())) || 
                                    (b.phone && String(b.phone).includes(searchQuery))
                                )
                            )" :key="item.id">
                
                                <button 
                                    type="button"
                                    @mousedown="selectMember(item.id, item.name, item.max_limit, item.has_active_loan)"
                                    class="w-full text-left p-2.5 text-xs hover:bg-blue-50 transition flex justify-between items-center bg-white border-0 border-b border-gray-100"
                                >
                                    <div>
                                        <span class="font-semibold text-gray-800" x-text="item.name"></span>
                                        <div class="text-[10px] text-blue-600 font-mono font-bold mt-0.5" x-text="'Capacity: KES ' + parseFloat(item.max_limit).toLocaleString('en-US', {minimumFractionDigits: 2})"></div>
                                    </div>
                                    <span class="text-[10px] text-gray-400 font-mono" x-text="item.phone ? '📞 ' + item.phone : 'No Phone'"></span>
                                </button>


                            </template>
                        </div>
                    </div>
                </div>

                <!-- 💡 SYSTEM CREDIT QUALIFICATION LIMIT BANNER -->
                <div id="eligibilityLimitBannerCard" class="p-3.5 bg-blue-50 border border-blue-100 text-blue-900 rounded-xl text-[11px] leading-relaxed hidden transition">
                    <span class="font-black uppercase tracking-wider text-blue-700 block mb-0.5">💡 System Credit Qualification Limit</span>
                    This profile holds a maximum eligible borrowing capacity of <strong class="font-mono text-blue-800 bg-blue-100 px-1.5 py-0.5 rounded text-xs font-black" id="eligibilityLimitSpanText">KES 0.00</strong> based on their net accumulated shares savings portfolio weight scaled against the active group <strong>{{ $activeMultiplier ?? 3 }}x loan multiplier rule</strong>.
                </div>


                <!-- 🚨 NEW: INSTANT FRONTEND ACTIVE RUNNING LOAN PROTECTION BANNER -->
                <div id="activeLoanLiabilityRiskBanner" class="p-3.5 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl text-[11px] leading-relaxed hidden transition animate-fadeIn">
                    <span class="font-black uppercase tracking-wider text-amber-700 block mb-0.5">⚠️ ACTIVE RUNNING DEBT DETECTED</span>
                    This member currently carries an outstanding, running loan contract balance on file. Per statutory group rules, they must fully settle their active liability profile before applying for fresh credit facilities.
                </div>


                <!-- LOAN INPUT PARAMETERS -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-data="{ reqAmt: 0, rate: {{ $defaultInterestRate ?? 8 }} }">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Loan Face Value Requested (KES) *</label>
                        <input name="amount" id="loanAmountRequestedInputField" x-model.number="reqAmt" type="number" step="0.01" required placeholder="e.g. 10000" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                        <p x-show="reqAmt > 0" class="text-[10px] text-emerald-700 font-mono font-bold mt-1">
                            Upfront Interest ({{ $defaultInterestRate ?? 8 }}%): KES <span x-text="((reqAmt || 0) * rate / 100).toLocaleString('en-US', {minimumFractionDigits: 2})"></span> |
                            Net Cash Disbursed: KES <span x-text="((reqAmt || 0) * (1 - rate / 100)).toLocaleString('en-US', {minimumFractionDigits: 2})"></span>
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Repayment Term (Months - Policy Max: {{ $defaultTermMonths ?? 1 }}) *</label>
                        <input name="duration_months" type="number" min="1" max="{{ $defaultTermMonths ?? 1 }}" value="{{ $defaultTermMonths ?? 1 }}" required class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                </div>


                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Application Date *</label>
                        <input type="date" name="loan_date" value="{{ date('Y-m-d') }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Interest Valuation Matrix</label>
                        <input type="text" Value="{{ $defaultInterestRate ?? 8 }}% Upfront Interest Rate" class="w-full border border-gray-200 rounded-lg p-2 text-xs bg-gray-50 text-gray-400 select-none" readonly>
                    </div>
                </div>

                <!-- 🚨 FRONTEND COMPLIANCE REJECTION INTERCEPT BANNER -->
                <div id="frontendMultiplierViolationAlert" class="p-3.5 bg-red-100 border-l-4 border-red-600 text-red-900 rounded-xl font-bold text-[11px] leading-relaxed hidden animate-pulse">
                    🛑 WARNING COMPLIANCE OVERRIDE BLOCK: The configured requested financial volume parameter exceeds this member's statutory maximum limit cap. Please decrease request parameters to execute form submission operations.
                </div>

                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" id="primarySubmitLoanFormButton" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-6 py-2.5 rounded-xl transition shadow-3xs">
                        Submit Your Loan Application
                    </button>
                </div>
            </form>
        </div>


            

                <!-- RIGHT SIDE-PANEL: VELOCITY AUDIT SUMMARY -->
                <div class="lg:col-span-1 bg-white p-4 rounded-xl shadow border border-gray-100 space-y-4">
                    <h4 class="font-bold text-gray-800 text-xs border-b pb-2 uppercase tracking-wide">Eligibility Requirements Check</h4>
                    
                    <div class="space-y-3 text-xs">
                        <div class="flex items-start gap-2.5 text-gray-600">
                            <span class="text-green-500 font-bold">✔</span>
                            <p><strong>Minimum Savings:</strong> Requested amount must be within {{ $activeMultiplier ?? 3 }}x total share accumulation ledger balance.</p>
                        </div>
                        <div class="flex items-start gap-2.5 text-gray-600">
                            <span class="text-green-500 font-bold">✔</span>
                            <p><strong>No Running Loans:</strong> Member must not possess an ongoing or unpaid active loan account.</p>
                        </div>
                        <div class="flex items-start gap-2.5 text-gray-600">
                            <span class="text-green-500 font-bold">✔</span>
                            <p><strong>Probation Period:</strong> Must have successfully fulfilled a minimum of {{ $minProbationMonths ?? 3 }} paid monthly contributions.</p>
                        </div>
                    </div>

                    
                    <div class="bg-blue-50/50 border border-blue-100 rounded-xl p-3 text-[11px] text-blue-700 leading-relaxed">
                        💡 <strong>Scoring Notice:</strong> The system automatically queries history files on click to output recommendations instantly.
                    </div>
                </div>

            </div>

            <!-- ========================================== -->
            <!-- 📋 VIEW STAGE: QUEUES DATA PANELS DISPLAY -->
            <!-- ========================================== -->
            
            
            <!-- ========================================== -->
            <!-- 📋 STAGE 1: LOAN APPLICATIONS SPLIT WORKSPACE -->
            <!-- ========================================== -->
            <div x-show="tab === 'applications'" 
                x-cloak x-data="{ selectedLoan: null }" 
                class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
    
            <!-- 🗂️ LEFT COLUMN: APPLICATIONS GRID LIST (Takes up 2/3 space) -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Loan Applications Queue</h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">Click on any pending application row below to pull up full credit analysis files.</p>
                </div>
                <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-blue-200">
                    {{ $applications->where('application_status', 'pending')->count() }} Pending
                </span>
            </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100/50 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Member Name</th>
                        <th class="px-4 py-3 text-left">Date Applied</th>
                        <th class="px-4 py-3 text-left">Amount Requested</th>
                        <th class="px-4 py-3 text-left">System Verdict</th>
                        <th class="px-4 py-3 text-right">Credit Score</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($applications as $loan)
                        @if($loan->application_status === 'pending')
                        <!-- Interactive Row: Click-activation updates the side-panel dynamically -->
                        <tr 
                            @click="selectedLoan = {
                                id: '{{ $loan->id }}',
                                name: '{{ $loan->borrower->full_name }}',
                                amount: '{{ number_format($loan->amount, 2) }}',
                                score: '{{ $loan->credit_score }}',
                                recommendation: '{{ $loan->system_recommendation }}',
                                date: '{{ \Carbon\Carbon::parse($loan->loan_date)->format('d M Y') }}',
                                duration: '{{ $loan->duration_months }} Months',
                                approve_url: '{{ route('loans.approve', $loan->id) }}',
                                reject_url: '{{ route('loans.reject', $loan->id) }}'
                            }"
                            :class="selectedLoan && selectedLoan.id == '{{ $loan->id }}' ? 'bg-blue-50/50 font-semibold border-l-4 border-blue-600' : 'hover:bg-gray-50/50 cursor-pointer'"
                            class="transition-all"
                        >
                            <td class="px-4 py-3.5 text-gray-800">{{ $loan->borrower->full_name }}</td>
                            <td class="px-4 py-3 text-gray-600 font-medium">
                                {{ \Carbon\Carbon::parse($loan->loan_date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-slate-700">KES {{ number_format($loan->amount, 2) }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $loan->system_recommendation === 'auto_approved' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' }}">
                                    {{ str_replace('_', ' ', $loan->system_recommendation) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold text-gray-700">{{ $loan->credit_score }} / 100</td>
                        </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No loan applications awaiting review.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $applications->links() }}</div>
        @endif
    

    </div>

    <!-- 📑 RIGHT COLUMN: WELFARE-STYLE INTERACTIVE AUDIT SIDE-PANEL (Takes up 1/3 space) -->
    <div class="lg:col-span-1">
        
        <!-- INITIAL EMPTY STATE PANEL CONTAINER placeholder placeholder -->
        <div x-show="!selectedLoan" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
            <span class="text-2xl block mb-2">🔍</span>
            <strong>No Application Selected</strong>
            <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any row in the application queue table on the left to process its credit review files instantly.</p>
        </div>

        <!-- LIVE DYNAMIC DOSSIER ANALYTICS FILES PANEL -->
        <div x-show="selectedLoan" x-cloak class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
            
            <!-- Dossier Header Section -->
            <div class="border-b pb-3 flex justify-between items-start">
                <div>
                    <h4 class="font-bold text-gray-800 text-sm" x-text="selectedLoan ? selectedLoan.name : ''"></h4>
                    <p class="text-[10px] text-gray-400 font-medium uppercase mt-0.5 tracking-wider">Credit Profile Summary</p>
                </div>
                <button @click="selectedLoan = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
            </div>

            <!-- Profile Summary Metrics Ledger Block -->
            <div class="space-y-2.5 text-xs border-b pb-4">
                <div class="flex justify-between">
                    <span class="text-gray-400">Requested Amount:</span>
                    <span class="font-bold text-gray-800" x-text="selectedLoan ? 'KES ' + selectedLoan.amount : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Repayment Period:</span>
                    <span class="font-medium text-gray-700" x-text="selectedLoan ? selectedLoan.duration : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Application Date:</span>
                    <span class="font-medium text-gray-600" x-text="selectedLoan ? selectedLoan.date : ''"></span>
                </div>
                <div class="flex justify-between items-center pt-1">
                    <span class="text-gray-400">System Recommendation:</span>
                    <span :class="selectedLoan && selectedLoan.recommendation === 'auto_approved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" x-text="selectedLoan ? selectedLoan.recommendation.replace('_', ' ') : ''"></span>
                </div>
            </div>

            <!-- Credit Scoring Progress Bar Metric Gauge -->
            <div class="space-y-1.5 border-b pb-4">
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-gray-600">Calculated Credit Rating Score</span>
                    <span :class="selectedLoan && selectedLoan.score >= 75 ? 'text-green-600' : 'text-red-600'" class="font-bold" x-text="selectedLoan ? selectedLoan.score + ' / 100' : ''"></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2">
                    <div :class="selectedLoan && selectedLoan.score >= 75 ? 'bg-green-500' : 'bg-red-500'" class="h-2 rounded-full transition-all duration-500" :style="'width: ' + (selectedLoan ? selectedLoan.score : 0) + '%'"></div>
                </div>
            </div>

            <!-- WORKFLOW PROCESSING DECISION ACTIONS ACTION FORM -->
            <div x-data="{ processingAction: null, submitting: false }" class="space-y-3 pt-1">
                
                <!-- Toggle Form buttons area -->
                <div x-show="!processingAction" class="grid grid-cols-2 gap-2 text-xs">
                    <button @click="processingAction = 'approve'" class="bg-green-600 hover:bg-green-700 text-white font-bold p-2 rounded-lg text-center transition">
                        ✔ Approve Request
                    </button>
                    <button @click="processingAction = 'reject'" class="bg-red-600 hover:bg-red-700 text-white font-bold p-2 rounded-lg text-center transition">
                        ❌ Reject Request
                    </button>
                </div>

                <!-- DYNAMIC APPROVAL DISPATCH FORM WITH OPTIONAL OVERRIDE -->
                <div x-show="processingAction === 'approve'" class="space-y-3 animate-slideIn">
                    <form :action="selectedLoan ? selectedLoan.approve_url : '#'" method="POST" @submit="submitting = true">
                        @csrf
                        <input type="hidden" name="_method" value="PATCH">
                        
                        <!-- NEW: APPROVED AMOUNT COUNTER-OFFER OVERRIDE FIELD -->
                        <div>
                            <label class="block text-[10px] font-bold text-gray-700 uppercase mb-1">
                                Approved Amount Override (Optional Counter-Offer)
                            </label>
                            <input 
                                type="number" 
                                name="approved_amount" 
                                placeholder="Leave blank to approve full requested size..." 
                                class="w-full text-xs p-2 border rounded-lg focus:ring-blue-500 mb-2"
                            >
                            <p class="text-[10px] text-gray-400 leading-normal">
                                If the member does not qualify for the full amount, type a lower eligible figure here. The system will automatically recalculate interest splits on submission.
                            </p>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-700 uppercase mb-1">Approval Notes / Justification *</label>
                            <textarea name="action_note" rows="2" required placeholder="Provide review justification notes..." class="w-full text-xs p-2 border rounded-lg focus:ring-green-500"></textarea>
                        </div>
                        
                        <div class="flex justify-end gap-1.5 mt-2 text-xs">
                            <button type="button" @click="processingAction = null" class="px-3 py-1.5 border rounded-lg text-gray-500">Back</button>
                            <button type="submit" :disabled="submitting" class="px-4 py-1.5 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700">
                                <span x-text="submitting ? 'Processing...' : 'Confirm Approve'"></span>
                            </button>
                        </div>
                    </form>
                </div>


                <!-- DYNAMIC REJECTION DISPATCH FLUID FORM -->
                <div x-show="processingAction === 'reject'" class="space-y-3 animate-slideIn">
                    <form :action="selectedLoan ? selectedLoan.reject_url : '#'" method="POST" @submit="submitting = true">
                        @csrf
                        <input type="hidden" name="_method" value="PATCH">
                        
                        <label class="block text-[10px] font-bold text-gray-700 uppercase mb-1">Rejection Explanation Reason *</label>
                        <textarea name="action_note" rows="2" required placeholder="Type the official rejection rationale comments here..." class="w-full text-xs p-2 border rounded-lg focus:ring-red-500"></textarea>
                        
                        <div class="flex justify-end gap-1.5 mt-2 text-xs">
                            <button type="button" @click="processingAction = null" class="px-3 py-1.5 border rounded-lg text-gray-500">Back</button>
                            <button type="submit" :disabled="submitting" class="px-4 py-1.5 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700">
                                <span x-text="submitting ? 'Processing...' : 'Confirm Reject'"></span>
                            </button>
                        </div>
                    </form>
                </div>

            </div> <!-- Closes Workflow Processing Decision Div -->
        </div> <!-- Closes Live Dynamic Dossier Analytics Panel Div -->
    </div> <!-- Closes Right Column Audit Side-Panel Div -->
</div> <!-- Closes Stage 1 Applications Split Workspace Master Div -->


            
            <!-- ========================================== -->
            <!-- ⚖️ STAGE 2: TREASURER REVIEW QUEUE SPLIT WORKSPACE -->
            <!-- ========================================== -->
            <div x-show="tab === 'review'" x-cloak x-data="{ selectedReview: null }" 
                class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
    
            <!-- 🗂️ LEFT COLUMN: REVIEW LIST (Takes up 2/3 space) -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Treasurer Review Center</h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">Click on any reviewed profile row below to pull up final disbursement tasks or rejection audit trails.</p>
                </div>
                <span class="bg-indigo-100 text-indigo-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-indigo-200">
                    {{ $reviewQueue->count() }} Processed
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100/50 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Borrower Name</th>
                            <th class="px-4 py-3 text-left">Applied Amount</th>
                            <th class="px-4 py-3 text-left">Approved Amount</th>
                            <th class="px-4 py-3 text-left">Decision Date</th>
                            <th class="px-4 py-3 text-right">Review Outcome</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($reviewQueue as $loan)
                            <!-- Interactive Row: Click-activation updates the side-panel dynamically -->
                            <tr 
                                @click="selectedReview = {
                                    id: '{{ $loan->id }}',
                                    name: '{{ addslashes($loan->borrower->full_name ?? 'Unknown Member') }}',
                                    amount: '{{ number_format($loan->amount, 2) }}',
                                    score: '{{ $loan->credit_score }}',
                                    outcome: '{{ $loan->application_status }}',
                                    notes: '{{ addslashes($loan->reviewer_notes ?? 'No process comments logged.') }}',
                                    disburse_url: '{{ route('loans.disburse', $loan->id) }}',
                                    reverse_url: '{{ route('loans.reverse', $loan->id) }}'
                                }"
                                :class="selectedReview && selectedReview.id == '{{ $loan->id }}' ? 'bg-blue-50/50 font-semibold border-l-4 border-indigo-600' : 'hover:bg-gray-50/50 cursor-pointer'"
                                class="transition-all {{ $loan->application_status === 'rejected' ? 'bg-red-50/10' : '' }}"
                            >
                                <td class="px-4 py-3.5 text-gray-800">{{ $loan->borrower->full_name ?? 'Unknown Profile' }}</td>
                                <td class="px-4 py-3 text-gray-500 font-medium">KES {{ number_format($loan->requested_amount ?? $loan->amount, 2) }}</td>
                                <td class="px-4 py-3 font-bold text-slate-700">KES {{ number_format($loan->approved_amount ?? $loan->amount, 2) }}</td>
                                <td class="px-4 py-3 text-gray-600 font-medium">
                                    {{ \Carbon\Carbon::parse($loan->reviewed_at ?? $loan->updated_at)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $loan->application_status === 'approved' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' }}">
                                        {{ strtoupper($loan->application_status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No reviewed applications found inside this stage.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reviewQueue->hasPages())
            <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $reviewQueue->links() }}</div>
        @endif
    </div>


        <!-- 📑 RIGHT COLUMN: WELFARE-STYLE INTERACTIVE DISBURSEMENT SIDE-PANEL (Takes up 1/3 space) -->
        <div class="lg:col-span-1">
        
            <!-- INITIAL EMPTY STATE PANEL CONTAINER -->
            <div x-show="!selectedReview" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
                <span class="text-2xl block mb-2">⚖️</span>
                <strong>No Record Selected</strong>
                <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any row inside the review queue table on the left to process its payout files or check historical comments.</p>
            </div>

            <!-- LIVE DYNAMIC DISBURSEMENT DOSSIER PANEL -->
            <div x-show="selectedReview" x-cloak 
                class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
            
                <!-- Dossier Header Section -->
                <div class="border-b pb-3 flex justify-between items-start">
                    <div>
                        <h4 class="font-bold text-gray-800 text-sm" x-text="selectedReview ? selectedReview.name : ''"></h4>
                        <p class="text-[10px] text-gray-400 font-medium uppercase mt-0.5 tracking-wider">Review & Settlement file</p>
                    </div>
                    <button @click="selectedReview = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
                </div>

                <!-- Profile Summary Metrics Ledger Block -->
                <div class="space-y-2.5 text-xs border-b pb-4">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Approved Allocation:</span>
                        <span class="font-bold text-gray-800" x-text="selectedReview ? 'KES ' + selectedReview.amount : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Credit Score Rating:</span>
                        <span class="font-bold text-gray-700" x-text="selectedReview ? selectedReview.score + ' / 100' : ''"></span>
                    </div>
                    <div class="flex justify-between items-center pt-1">
                        <span class="text-gray-400">Review Outcome Status:</span>
                        <span :class="selectedReview && selectedReview.outcome === 'approved' ? 'bg-green-100 text-green-700 border-green-200' : 'bg-red-100 text-red-700 border-red-200'" class="px-2 py-0.5 rounded text-[10px] font-bold border uppercase" x-text="selectedReview ? selectedReview.outcome : ''"></span>
                    </div>
                </div>

                <!-- Treasurer Justification Notes Memo -->
                <div class="space-y-1.5 border-b pb-4 text-xs">
                    <span class="text-gray-400 block font-medium">Processing Justification Notes:</span>
                    <div class="bg-gray-50 border rounded-lg p-3 text-gray-600 italic leading-normal text-[11px]" 
                        x-text="selectedReview ? selectedReview.notes : ''"></div>
                </div>

                <!-- WORKFLOW PACING ACTION FORM BUTTON -->
            <div x-data="{ submitting: false }" class="pt-1">
                <template x-if="selectedReview && selectedReview.outcome === 'approved'">
                    
                    <form :action="selectedReview.disburse_url" method="POST" @submit="submitting = true">
                        @csrf
                        <input type="hidden" name="_method" value="PATCH">
                        
                        <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 text-[11px] text-blue-700 leading-normal mb-3">
                            📢 <strong>Disbursement Notice:</strong> Clicking confirm below executes capital payout tracking lines and builds your rolling repayment schedules automatically [source: 2].
                        </div>

                        <div class="mb-3 text-left">
                            <label class="block text-[10px] font-bold text-gray-700 uppercase mb-1">
                                Disbursement Reference Code (Optional)
                            </label>
                            <input 
                                type="text" 
                                name="transaction_code" 
                                placeholder="e.g. MPESA-TX-REF / CHEQUE-NO" 
                                class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-blue-500"
                            >
                        </div>

                        <button type="submit" :disabled="submitting" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold p-2.5 rounded-lg text-center transition shadow-3xs text-xs">
                            <span x-text="submitting ? 'Processing Capital Payout...' : '💸 Confirm Capital Funds Disbursement'"></span>
                        </button>
                    </form>
                </template>

                                @hasanyrole('admin|treasurer')
                    <template x-if="selectedReview && selectedReview.outcome === 'approved'">
                        <button type="button"
                                @click="$dispatch('open-loan-reversal', {
                                    id: selectedReview.id,
                                    name: selectedReview.name,
                                    amount: selectedReview.amount,
                                    url: selectedReview.reverse_url,
                                    isDisbursed: false
                                })"
                                class="w-full mt-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold p-2 rounded-lg text-center transition text-xs">
                            🛑 Cancel Approved Loan
                        </button>
                    </template>
                @endhasanyrole


                </div>

            </div> <!-- Closes Live Dynamic Disbursement Dossier Panel Div -->
        </div> <!-- Closes Right Column Disbursement Side-Panel Div -->
    </div> <!-- Closes Stage 2 Review Queue Split Workspace Master Div -->


            
                        <!-- ========================================== -->
            <!-- 🟢 STAGE 3: ACTIVE LOANS PORTFOLIO SPLIT WORKSPACE -->
            <!-- ========================================== -->
            <div x-show="tab === 'active'" x-cloak x-data="{ selectedActive: null }" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
    
            <!-- 🗂️ LEFT COLUMN: ACTIVE PORTFOLIO LIST (Takes up 2/3 space) -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                <div class="p-4 bg-gray-50/80 border-b flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Active Servicing Portfolio</h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">Click on any active profile row below to pull up payment metrics or trigger manual repayment collections.</p>
                    </div>
                    <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-green-200">
                        {{ $activeLoans->count() }} Active
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-gray-100/50 text-gray-600 border-b">
                            <tr>
                                <th class="px-4 py-3 text-left">Member Name</th>
                                <th class="px-4 py-3 text-left">Date Disbursed</th>
                                <th class="px-4 py-3 text-left">Amount Disbursed</th>
                                <th class="px-4 py-3 text-left">Total Borrowed</th>
                                <th class="px-4 py-3 text-right">Outstanding Debt</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($activeLoans as $loan)
                                                        <tr 
                                @click="selectedActive = {
                                    id: '{{ $loan->id }}',
                                    name: '{{ addslashes($loan->borrower->full_name) }}',
                                    principal: '{{ number_format($loan->amount, 2) }}',
                                    net_disbursed: '{{ number_format($loan->net_disbursed_amount ?? $loan->amount, 2) }}',
                                    total_payable: '{{ number_format($loan->total_payable, 2) }}',
                                    repaid: '{{ number_format($loan->totalRepaid(), 2) }}',
                                    raw_repaid: {{ (float) $loan->totalRepaid() }},
                                    balance: '{{ number_format($loan->balance, 2) }}',
                                    due_date: '{{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}',
                                    rate: '{{ $loan->total_payable > 0 ? round(($loan->totalRepaid() / $loan->total_payable) * 100, 1) : 0 }}',
                                    repay_url: '{{ route('repayments.create', ['loan_id' => $loan->id]) }}',
                                    statement_url: '{{ route('repayments.show', $loan->id) }}',
                                    schedule_url: '{{ route('loans.schedule_view', $loan->id) }}',
                                    reverse_url: '{{ route('loans.reverse', $loan->id) }}'
                                }"
                                :class="selectedActive && selectedActive.id == '{{ $loan->id }}' ? 'bg-blue-50/50 font-semibold border-l-4 border-green-600' : 'hover:bg-gray-50/50 cursor-pointer'"
                                class="transition-all"
                            >
                                <td class="px-4 py-3.5 text-gray-800">{{ $loan->borrower->full_name }}</td>
                                <td class="px-4 py-3.5 text-gray-600">
                                    {{ $loan->disbursed_at ? \Carbon\Carbon::parse($loan->disbursed_at)->format('d M Y') : \Carbon\Carbon::parse($loan->disbursement_date)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-gray-700">KES {{ number_format($loan->net_disbursed_amount ?? $loan->amount, 2) }}</td>
                                <td class="px-4 py-3.5 text-gray-500">KES {{ number_format($loan->total_payable, 2) }}</td>
                                <td class="px-4 py-3.5 text-right font-bold text-red-600">KES {{ number_format($loan->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No active loans currently servicing inside records.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if($activeLoans->hasPages())
                    <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $activeLoans->links() }}</div>
                @endif
            </div>


                        <!-- 📑 RIGHT COLUMN: WELFARE-STYLE INTERACTIVE PORTFOLIO SIDE-PANEL (Takes up 1/3 space) -->
            <div class="lg:col-span-1">
                
                <!-- INITIAL EMPTY STATE PANEL CONTAINER -->
                <div x-show="!selectedActive" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
                    <span class="text-2xl block mb-2">🟢</span>
                    <strong>No Active Loan Selected</strong>
                    <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any row inside the active portfolio table on the left to track repayment balances or process collections instantly.</p>
                </div>

                <!-- LIVE DYNAMIC ACTIVE LEDGER FILE DOSSIER PANEL -->
                <div x-show="selectedActive" x-cloak class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
                    
                    <div class="border-b pb-3 flex justify-between items-start">
                        <div>
                            <h4 class="font-bold text-gray-800 text-sm" x-text="selectedActive ? selectedActive.name : ''"></h4>
                            <p class="text-[10px] text-gray-400 font-medium uppercase mt-0.5 tracking-wider">Servicing Asset File</p>
                        </div>
                        <button @click="selectedActive = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
                    </div>

                    <div class="space-y-2.5 text-xs border-b pb-4">
                        <div class="flex justify-between">
                            <span class="text-gray-400">Loan Face Value (Principal):</span>
                            <span class="font-semibold text-gray-700" x-text="selectedActive ? 'KES ' + selectedActive.principal : ''"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Net Cash Disbursed:</span>
                            <span class="font-bold text-emerald-700" x-text="selectedActive ? 'KES ' + selectedActive.net_disbursed : ''"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Total Obligation Cost:</span>
                            <span class="font-semibold text-gray-700" x-text="selectedActive ? 'KES ' + selectedActive.total_payable : ''"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Total Capital Repaid:</span>
                            <span class="font-bold text-green-600" x-text="selectedActive ? 'KES ' + selectedActive.repaid : ''"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Outstanding Balance:</span>
                            <span class="font-black text-red-600" x-text="selectedActive ? 'KES ' + selectedActive.balance : ''"></span>
                        </div>
                        <div class="flex justify-between pt-1">
                            <span class="text-gray-400">Final Maturity Date:</span>
                            <span class="font-semibold text-gray-800" x-text="selectedActive ? selectedActive.due_date : ''"></span>
                        </div>
                    </div>

                    <div class="space-y-1.5 border-b pb-4">
                        <div class="flex justify-between text-xs font-semibold">
                            <span class="text-gray-600">Amortization Recovery Rate</span>
                            <span class="text-green-600 font-bold" x-text="selectedActive ? selectedActive.rate + '%' : ''"></span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="bg-green-500 h-2 rounded-full transition-all duration-500" :style="'width: ' + (selectedActive ? selectedActive.rate : 0) + '%'"></div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 pt-1 text-xs">
                        <div class="grid grid-cols-2 gap-2 mt-1">
                            <a :href="selectedActive ? selectedActive.statement_url : '#'" class="bg-white hover:bg-gray-50 text-gray-700 font-semibold p-2 border border-gray-200 rounded-lg text-center transition">
                                📜 View Statement
                            </a>
                            <a :href="selectedActive ? selectedActive.schedule_url : '#'" class="bg-white hover:bg-gray-50 text-gray-700 font-semibold p-2 border border-gray-200 rounded-lg text-center transition">
                                📅 Open Schedule
                            </a>
                        </div>
                        
                        <a :href="selectedActive ? selectedActive.repay_url : '#'" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold p-2.5 rounded-lg text-center transition shadow-3xs flex items-center justify-center gap-1.5">
                            💵 Collect / Record Loan Repayment
                        </a>

                                                @hasanyrole('admin|treasurer')
                            <template x-if="selectedActive && selectedActive.raw_repaid <= 0">
                                <button type="button"
                                        @click="$dispatch('open-loan-reversal', {
                                            id: selectedActive.id,
                                            name: selectedActive.name,
                                            amount: selectedActive.net_disbursed,
                                            url: selectedActive.reverse_url,
                                            isDisbursed: true
                                        })"
                                        class="w-full bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold p-2 rounded-lg text-center transition text-xs">
                                    🛑 Reverse Disbursed Loan (Wrong Entry)
                                </button>
                            </template>
                        @endhasanyrole

                    </div>

                </div>
            </div>
        </div> <!-- Closes Stage 3 Active Loans Split Workspace Master Div -->


            
            <!-- ========================================== -->
            <!-- ⚠️ STAGE 4: OVERDUE LOANS DELINQUENCIES SPLIT WORKSPACE -->
            <!-- ========================================== -->
            <div x-show="tab === 'overdue'" 
                x-cloak x-data="{ selectedOverdue: null }" 
                class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4"
            >
    
            <!-- 🗂️ LEFT COLUMN: OVERDUE LIST (Takes up 2/3 space) -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                <div class="p-4 bg-red-50/50 border-b flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-red-700 text-sm">Overdue Delinquencies Portfolio</h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">Click on any overdue row below to view penalty parameters or run recovery repayment collections.</p>
                    </div>
                        <span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-red-200">
                            {{ $overdueLoans->count() }} Delinquent
                        </span>
                </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100/50 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Member Name</th>
                        <th class="px-4 py-3 text-left">Date Disbursed</th>
                        <th class="px-4 py-3 text-left">Disbursed Amount</th>
                        <th class="px-4 py-3 text-left">Total Due Balance</th>
                        <th class="px-4 py-3 text-right">Accrued Penalties</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($overdueLoans as $loan)
                        <!-- Interactive Row: Click-activation updates the side-panel dynamically -->
                        <tr 
                            @click="selectedOverdue = {
                                id: '{{ $loan->id }}',
                                name: '{{ $loan->borrower->full_name }}',
                                original_amount: '{{ number_format($loan->amount, 2) }}',
                                total_payable: '{{ number_format($loan->total_payable, 2) }}',
                                total_repaid: '{{ number_format($loan->totalRepaid(), 2) }}',
                                balance: '{{ number_format($loan->balance, 2) }}',
                                penalties: '{{ number_format($loan->penalty_amount ?? 0, 2) }}',
                                due_date: '{{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}',
                                repay_url: '{{ route('repayments.create', ['loan_id' => $loan->id]) }}',
                                statement_url: '{{ route('repayments.show', $loan->id) }}',
                                schedule_url: '{{ route('loans.schedule_view', $loan->id) }}'
                            }"
                            :class="selectedOverdue && selectedOverdue.id == '{{ $loan->id }}' ? 'bg-red-50/40 font-semibold border-l-4 border-red-600' : 'hover:bg-gray-50/30 cursor-pointer'"
                            class="transition-all bg-red-50/5"
                        >
                            <td class="px-4 py-3.5 text-gray-800 font-medium">{{ $loan->borrower->full_name }}</td>
                            <td class="px-4 py-3.5 text-gray-600 font-medium">
                                {{ $loan->disbursed_at ? \Carbon\Carbon::parse($loan->disbursed_at)->format('d M Y') : \Carbon\Carbon::parse($loan->disbursement_date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 text-gray-600">KES {{ number_format($loan->amount, 2) }}</td>
                            <td class="px-4 py-3.5 font-bold text-red-600">KES {{ number_format($loan->balance, 2) }}</td>
                            <td class="px-4 py-3.5 text-right font-bold text-orange-600">KES {{ number_format($loan->penalty_amount ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-400 italic">🎉 Flawless book record! No overdue loans outstanding inside system rows.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($overdueLoans->hasPages())
            <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $overdueLoans->links() }}</div>
        @endif

    </div>

    <!-- 📑 RIGHT COLUMN: WELFARE-STYLE COLLECTIONS SIDE-PANEL (Takes up 1/3 space) -->
    <div class="lg:col-span-1">
        
        <!-- INITIAL EMPTY STATE PANEL CONTAINER -->
        <div x-show="!selectedOverdue" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
            <span class="text-2xl block mb-2">⚠️</span>
            <strong>No Delinquent Account Selected</strong>
            <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any row inside the overdue delinquencies portfolio table on the left to track arrears or run emergency collections.</p>
        </div>

        <!-- LIVE DYNAMIC OVERDUE LEDGER FILE DOSSIER PANEL -->
        <div x-show="selectedOverdue" x-cloak class="bg-white rounded-xl shadow border border-red-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
            
            <!-- Dossier Header Section -->
            <div class="border-b pb-3 flex justify-between items-start">
                <div>
                    <h4 class="font-bold text-gray-800 text-sm" x-text="selectedOverdue ? selectedOverdue.name : ''"></h4>
                    <p class="text-[10px] text-red-500 font-bold uppercase mt-0.5 tracking-wider">⚠️ Delinquency Risk Profile</p>
                </div>
                <button @click="selectedOverdue = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
            </div>

            <!-- Profile Summary Metrics Ledger Block -->
            <div class="space-y-2.5 text-xs border-b pb-4">
                <div class="flex justify-between">
                    <span class="text-gray-400">Maturity Due Target:</span>
                    <span class="font-semibold text-gray-800" x-text="selectedOverdue ? selectedOverdue.due_date : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Total Obligation Cost:</span>
                    <span class="font-semibold text-gray-700" x-text="selectedOverdue ? 'KES ' + selectedOverdue.total_payable : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Total Amount Recovered:</span>
                    <span class="font-semibold text-green-600" x-text="selectedOverdue ? 'KES ' + selectedOverdue.total_repaid : ''"></span>
                </div>
                <div class="flex justify-between border-t pt-2 mt-1">
                    <span class="text-gray-500 font-medium">Total Balance Due (Incl. Fines):</span>
                    <span class="font-bold text-red-600 text-sm" x-text="selectedOverdue ? 'KES ' + selectedOverdue.balance : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 font-medium">Accrued Fine Penalties:</span>
                    <span class="font-bold text-orange-600 text-sm" x-text="selectedOverdue ? 'KES ' + selectedOverdue.penalties : ''"></span>
                </div>

            </div>

            <!-- EMERGENCY COLLECTIONS QUICK ACTION PANEL HUB -->
            <div class="flex flex-col gap-2 pt-1 text-xs">
                
                

                <!-- SECONDARY AUDIT DATA PATHS -->
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <a :href="selectedOverdue ? selectedOverdue.statement_url : '#'" class="bg-white hover:bg-gray-50 text-gray-700 font-semibold p-2 border border-gray-200 rounded-lg text-center transition">
                        📜 View Statement
                    </a>
                    <a :href="selectedOverdue ? selectedOverdue.schedule_url : '#'" class="bg-white hover:bg-gray-50 text-gray-700 font-semibold p-2 border border-gray-200 rounded-lg text-center transition">
                        📅 Billing Calendar
                    </a>
                </div>

                <!-- 💰 RECORD REPAYMENT ACTION BUTTON -->
                <a :href="selectedOverdue ? selectedOverdue.repay_url : '#'" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold p-2.5 rounded-lg text-center transition shadow-3xs flex items-center justify-center gap-1.5">
                    🚨 Emergency Recovery Repayment
                </a>

            </div>

        </div> <!-- Closes Live Dynamic Overdue Ledger File Dossier Panel Div -->
    </div> <!-- Closes Right Column Overdue Side-Panel Div -->
</div> <!-- Closes Stage 4 Overdue Loans Split Workspace Master Div -->



            <!-- ========================================== -->
            <!-- 🛑 STAGE 4B: CANCELLED & REVERSED LOANS SPLIT WORKSPACE -->
            <!-- ========================================== -->
            <div x-show="tab === 'cancelled'"
                 x-cloak
                 x-data="{ selectedCancelled: null }"
                 class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">

                <!-- LEFT COLUMN: CANCELLED / REVERSED LIST (2/3 space) -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                    <div class="p-4 bg-rose-50/40 border-b flex justify-between items-center">
                        <div>
                            <h3 class="font-bold text-rose-800 text-sm">Cancelled &amp; Reversed Loans Directory</h3>
                            <p class="text-[11px] text-gray-500 mt-0.5">Click any voided loan row below to inspect its reversal audit trail and full dossier.</p>
                        </div>
                        <span class="bg-rose-100 text-rose-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-rose-200">
                            {{ $cancelledLoans->total() }} Voided
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-100/50 text-gray-600 border-b">
                                <tr>
                                    <th class="px-4 py-3 text-left">Loan Ref</th>
                                    <th class="px-4 py-3 text-left">Member Name</th>
                                    <th class="px-4 py-3 text-left">Face Value</th>
                                    <th class="px-4 py-3 text-left">Voided Date</th>
                                    <th class="px-4 py-3 text-right">Audit Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                                                @forelse($cancelledLoans as $loan)
                                    @php
                                        $latestVoidLog = $loan->histories()
                                            ->with('user')
                                            ->whereIn('event', ['loan_reversed', 'loan_cancelled'])
                                            ->latest()
                                            ->first();
                                        $voidedByName = $latestVoidLog?->user?->name ?? 'System Officer';
                                    @endphp
                                    <tr
                                        @click="selectedCancelled = {
                                            id: '{{ $loan->id }}',
                                            ref: '#LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}',
                                            name: '{{ addslashes($loan->borrower->full_name ?? 'Unknown Member') }}',
                                            principal: '{{ number_format($loan->amount, 2) }}',
                                            net_disbursed: '{{ number_format($loan->net_disbursed_amount ?? ($loan->amount - $loan->interest_amount), 2) }}',
                                            status: '{{ strtoupper($loan->loan_status) }}',
                                            was_disbursed: {{ !is_null($loan->disbursed_at) ? 'true' : 'false' }},
                                            voided_by: '{{ addslashes($voidedByName) }}',
                                            voided_at: '{{ \Carbon\Carbon::parse($latestVoidLog?->created_at ?? $loan->updated_at)->format('d M Y H:i') }}',
                                            reason: '{{ addslashes($latestVoidLog->description ?? 'Voided and logged in central audit trail.') }}',
                                            details_url: '{{ route('loans.show', $loan->id) }}'
                                        }"
                                        :class="selectedCancelled && selectedCancelled.id == '{{ $loan->id }}' ? 'bg-red-50/50 font-semibold border-l-4 border-red-700' : 'hover:bg-gray-50/50 cursor-pointer'"
                                        class="transition-all"
                                    >

                                        <td class="px-4 py-3.5 font-mono font-bold text-gray-500">
                                            #LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-gray-800 font-medium">
                                            {{ $loan->borrower->full_name ?? 'Unknown Member' }}
                                        </td>
                                        <td class="px-4 py-3.5 text-gray-600 font-semibold">
                                            KES {{ number_format($loan->amount, 2) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-gray-500 font-mono">
                                            {{ \Carbon\Carbon::parse($loan->updated_at)->format('d M Y') }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-rose-100 text-rose-700 border border-rose-200">
                                                {{ strtoupper($loan->loan_status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">
                                            No cancelled or reversed loans recorded.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($cancelledLoans->hasPages())
                        <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $cancelledLoans->links() }}</div>
                    @endif
                </div>

                <!-- RIGHT COLUMN: VOIDED AUDIT DOSSIER SIDE-PANEL (1/3 space) -->
                <div class="lg:col-span-1">
                    <div x-show="!selectedCancelled" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
                        <span class="text-2xl block mb-2">🛑</span>
                        <strong>No Voided Loan Selected</strong>
                        <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any row in the cancelled/reversed table on the left to inspect its audit rationale and reserve restoration details.</p>
                    </div>

                    <div x-show="selectedCancelled" x-cloak class="bg-white rounded-xl shadow border border-rose-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
                        <div class="border-b pb-3 flex justify-between items-start">
                            <div>
                                <h4 class="font-bold text-gray-800 text-sm" x-text="selectedCancelled ? selectedCancelled.name : ''"></h4>
                                <p class="text-[10px] text-rose-600 font-bold uppercase mt-0.5 tracking-wider" x-text="selectedCancelled ? selectedCancelled.ref + ' • ' + selectedCancelled.status : ''"></p>
                            </div>
                            <button @click="selectedCancelled = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
                        </div>

                                                <div class="space-y-2.5 text-xs border-b pb-4">
                            <div class="flex justify-between">
                                <span class="text-gray-400">Original Face Value:</span>
                                <span class="font-semibold text-gray-700" x-text="selectedCancelled ? 'KES ' + selectedCancelled.principal : ''"></span>
                            </div>
                            <template x-if="selectedCancelled && selectedCancelled.was_disbursed">
                                <div class="flex justify-between">
                                    <span class="text-gray-400">Net Cash Restored to Reserve:</span>
                                    <span class="font-bold text-emerald-700" x-text="'KES ' + selectedCancelled.net_disbursed"></span>
                                </div>
                            </template>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Remaining Liability:</span>
                                <span class="font-black text-gray-500">KES 0.00</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400" x-text="selectedCancelled && selectedCancelled.status === 'REVERSED' ? 'Reversed By:' : 'Cancelled By:'"></span>
                                <span class="font-bold text-gray-800" x-text="selectedCancelled ? '👤 ' + selectedCancelled.voided_by : ''"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Voided Timestamp:</span>
                                <span class="font-mono text-gray-700" x-text="selectedCancelled ? selectedCancelled.voided_at : ''"></span>
                            </div>
                        </div>


                        <div class="space-y-1.5 text-xs">
                            <span class="text-gray-400 block font-medium">Audit Trail &amp; Reversal Memo:</span>
                            <div class="bg-rose-50/50 border border-rose-100 rounded-lg p-3 text-gray-700 italic leading-normal text-[11px]"
                                 x-text="selectedCancelled ? selectedCancelled.reason : ''"></div>
                        </div>

                        <div class="pt-1 text-xs">
                            <a :href="selectedCancelled ? selectedCancelled.details_url : '#'"
                               class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold p-2.5 rounded-lg text-center transition block">
                                📂 Open Full Loan Audit File
                            </a>
                        </div>
                    </div>
                </div>

            </div>




<!-- COMPLETED LEDGERS -->
<!-- ========================================== -->
<!-- ✅ STAGE 5: COMPLETED LOANS PORTFOLIO SPLIT WORKSPACE -->
<!-- ========================================== -->
<div x-show="tab === 'completed'" x-cloak x-data="{ selectedCompleted: null }" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
    
    <!-- 🗂️ LEFT COLUMN: COMPLETED PORTFOLIO LIST (Takes up 2/3 space) -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-green-50/30 border-b flex justify-between items-center">
            <div>
                <h3 class="font-bold text-green-700 text-sm">Completed & Closed Ledgers</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Click on any settled profile row below to pull up archived statement receipt registries or closed asset audits.</p>
            </div>
            <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-green-200">
                {{ $completedLoans->count() }} Settled
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100/50 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Member Name</th>
                        <th class="px-4 py-3 text-left">Date Disbursed</th>
                        <th class="px-4 py-3 text-left">Amount Borrowed (Principal)</th>
                        <th class="px-4 py-3 text-left">Total Repaid (With Interest)</th>
                        <th class="px-4 py-3 text-right">Amortization Period</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($completedLoans as $loan)
                        <!-- Interactive Row: Click-activation updates the side-panel dynamically -->
                        <tr 
                            @click="selectedCompleted = {
                                id: '{{ $loan->id }}',
                                name: '{{ $loan->borrower->full_name }}',
                                principal: '{{ number_format($loan->amount, 2) }}',
                                total_payable: '{{ number_format($loan->total_payable, 2) }}',
                                total_repaid: '{{ number_format($loan->totalRepaid(), 2) }}',
                                closed_at: '{{ $loan->completed_at ? \Carbon\Carbon::parse($loan->completed_at)->format('d M Y') : 'Fully Settled' }}',
                                duration: '{{ $loan->duration_months }} Months',
                                statement_url: '{{ route('repayments.show', $loan->id) }}',
                                schedule_url: '{{ route('loans.schedule_view', $loan->id) }}'
                            }"
                            :class="selectedCompleted && selectedCompleted.id == '{{ $loan->id }}' ? 'bg-green-50/40 font-semibold border-l-4 border-green-600' : 'hover:bg-gray-50/50 cursor-pointer'"
                            class="transition-all bg-green-50/5"
                        >
                            <td class="px-4 py-3.5 text-gray-800 font-medium">{{ $loan->borrower->full_name }}</td>
                            <td class="px-4 py-3.5 text-gray-600 font-medium">
                                {{ $loan->disbursed_at ? \Carbon\Carbon::parse($loan->disbursed_at)->format('d M Y') : \Carbon\Carbon::parse($loan->disbursement_date)->format('d M Y') }} <!-- 🚀 ADDED -->
                            </td>
                            <td class="px-4 py-3.5 text-gray-600">KES {{ number_format($loan->amount, 2) }}</td>
                            <td class="px-4 py-3.5 text-green-600 font-bold">KES {{ number_format($loan->total_payable, 2) }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-gray-600">{{ $loan->duration_months }} Months</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No fully completed accounts found inside active portfolio records.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($completedLoans->hasPages())
            <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $completedLoans->links() }}</div>
        @endif

    </div>

    <!-- 📑 RIGHT COLUMN: WELFARE-STYLE AUDIT CLOSED SIDE-PANEL (Takes up 1/3 space) -->
    <div class="lg:col-span-1">
        
        <!-- INITIAL EMPTY STATE PANEL CONTAINER -->
        <div x-show="!selectedCompleted" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
            <span class="text-2xl block mb-2">✅</span>
            <strong>No Closed Account Selected</strong>
            <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any row inside the completed ledgers table on the left to verify full settlement logs or print final clearance statements.</p>
        </div>

        <!-- LIVE DYNAMIC CLOSED LEDGER FILE DOSSIER PANEL -->
        <div x-show="selectedCompleted" x-cloak class="bg-white rounded-xl shadow border border-green-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
            
            <!-- Dossier Header Section -->
            <div class="border-b pb-3 flex justify-between items-start">
                <div>
                    <h4 class="font-bold text-gray-800 text-sm" x-text="selectedCompleted ? selectedCompleted.name : ''"></h4>
                    <p class="text-[10px] text-green-600 font-bold uppercase mt-0.5 tracking-wider">🔒 Archived Closed File</p>
                </div>
                <button @click="selectedCompleted = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
            </div>

            <!-- Profile Summary Metrics Ledger Block -->
            <div class="space-y-2.5 text-xs border-b pb-4">
                <div class="flex justify-between">
                    <span class="text-gray-400">Archived Term Duration:</span>
                    <span class="font-medium text-gray-700" x-text="selectedCompleted ? selectedCompleted.duration : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Original Principal Borrowed:</span>
                    <span class="font-semibold text-gray-700" x-text="selectedCompleted ? 'KES ' + selectedCompleted.principal : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Total Obligation Cost:</span>
                    <span class="font-semibold text-gray-700" x-text="selectedCompleted ? 'KES ' + selectedCompleted.total_payable : ''"></span>
                </div>
                <div class="flex justify-between border-t pt-2 mt-1">
                    <span class="text-gray-500 font-semibold">Total Recovered Capital:</span>
                    <span class="font-bold text-green-600" x-text="selectedCompleted ? 'KES ' + selectedCompleted.total_repaid : ''"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 font-semibold">Outstanding Balance Arrears:</span>
                    <span class="font-black text-gray-400">KES 0.00</span>
                </div>
                <div class="flex justify-between border-t pt-2 mt-1">
                    <span class="text-gray-400">Settlement Closure Milestone:</span>
                    <span class="font-bold text-gray-700" x-text="selectedCompleted ? selectedCompleted.closed_at : ''"></span>
                </div>
            </div>

            <!-- AUDIT ARCHIVE HISTORICAL RECOVERY VIEW PATHS LINK -->
            <div class="space-y-2 pt-1 text-xs">
                
                <a :href="selectedCompleted ? selectedCompleted.statement_url : '#'" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold p-2.5 rounded-lg text-center transition shadow-3xs flex items-center justify-center gap-1.5">
                    📜 View Archived Repayments Statement
                </a>

                <a :href="selectedCompleted ? selectedCompleted.schedule_url : '#'" class="w-full bg-white hover:bg-gray-50 text-gray-700 font-semibold p-2 border border-gray-200 rounded-lg text-center transition block">
                    📅 View Settled Amortization Calendar
                </a>

                <div class="bg-green-50 border border-green-100 rounded-xl p-3 text-[11px] text-green-700 leading-normal text-center font-medium select-none">
                    🎉 This credit account has been cleared and fully audited.
                </div>

            </div>

        </div> <!-- Closes Live Dynamic Closed Ledger File Dossier Panel Div -->
    </div> <!-- Closes Right Column Completed Side-Panel Div -->
</div> <!-- Closes Stage 5 Completed Loans Split Workspace Master Div -->

</div>

    
    <!-- CREATE LOAN MODAL -->
    <div
        x-show="openCreate"
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        x-cloak
    >
        <div class="bg-white w-full max-w-lg rounded-xl shadow p-6">

            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold">New Loan Application</h2>

                <button @click="openCreate = false" class="text-gray-500 text-xl">
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('loans.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="text-sm">Borrower</label>
                <select name="borrower_id" class="w-full border rounded p-2 text-xs font-semibold text-gray-700 bg-white">
                    @foreach($borrowers as $borrower)
                        <!-- 🛡️ SAFETY GATE: Keeps operators from inadvertently processing applications for inactive member profiles -->
                        @if(strtolower($borrower->borrower_status ?? 'active') === 'active')
                            <option value="{{ $borrower->id }}">
                                👤 {{ $borrower->firstname }} {{ $borrower->lastname }}
                            </option>
                        @else
                            <option value="{{ $borrower->id }}" disabled class="text-gray-300 bg-gray-50 italic select-none">
                                👤 {{ $borrower->firstname }} {{ $borrower->lastname }} [🔒 LOCKED / EXITED ACCOUNT]
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>


            <div>
                <label class="text-sm">Amount</label>
                <input name="amount" type="number" class="w-full border rounded p-2">
            </div>

            <div>
                <label class="block text-sm font-medium">Application Date</label>
                <input type="date" name="loan_date" value="{{ date('Y-m-d') }}" class="w-full border rounded-lg p-2" required>
            </div>

            <div>
                <label class="block text-sm font-medium">Interest Rate (%)</label>
                <input type="text" value="8" 
                    class="w-full border rounded-lg p-2 bg-gray-100 text-gray-500"
                    readonly
                >
            </div>

            <div>
                <label class="text-sm">Duration (Months)</label>
                <input name="duration_months" type="number" class="w-full border rounded p-2">
            </div>

            <div class="flex justify-end gap-2">
                <button type="button"
                        @click="openCreate = false"
                        class="px-4 py-2 border rounded">
                    Cancel
                </button>

                <button class="px-4 py-2 bg-blue-600 text-white rounded">
                    Submit Application
                </button>
            </div>
        </form>

    </div>
</div>


{{-- SHARED LOAN REVERSAL / CANCELLATION MODAL --}}
@hasanyrole('admin|treasurer')
<div x-data="{ open: false, target: null, submitting: false }"
     @open-loan-reversal.window="target = $event.detail; open = true; submitting = false"
     x-show="open"
     x-cloak
     x-transition.opacity
     class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-black/50 backdrop-blur-2xs p-4">

    <div @click.away="open = false"
         class="bg-white rounded-2xl border border-gray-100 shadow-2xl w-full max-w-md overflow-hidden text-left font-sans">

        <div class="p-4 bg-slate-900 text-white flex justify-between items-center font-bold text-xs uppercase tracking-wider">
            <span x-text="target && target.isDisbursed ? '🛑 Initiate Disbursed Loan Reversal' : '🛑 Cancel Pre-Disbursement Loan'"></span>
            <button type="button" @click="open = false" class="text-slate-400 hover:text-white font-bold text-base leading-none">&times;</button>
        </div>

        <form :action="target ? target.url : '#'" method="POST" @submit="submitting = true" class="p-5 space-y-4">
            @csrf

            <div class="bg-gray-50 border border-gray-200 p-3 rounded-xl text-[11px] text-gray-600 space-y-1">
                <div><strong class="text-gray-400">Loan ID:</strong> <span x-text="target ? '#LN-' + String(target.id).padStart(5, '0') : ''"></span></div>
                <div><strong class="text-gray-400">Member Profile:</strong> <span x-text="target ? target.name : ''"></span></div>
                <div>
                    <strong class="text-gray-400" x-text="target && target.isDisbursed ? 'Net Cash Restored to Reserve:' : 'Approved Allocation:'"></strong>
                    <span class="font-bold text-gray-800" x-text="target ? 'KES ' + target.amount : ''"></span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">
                    Mandatory Reversal Rationale *
                </label>
                <textarea name="reversal_reason"
                          rows="3"
                          required
                          minlength="10"
                          placeholder="Type the specific reason why this loan is being cancelled or reversed..."
                          class="w-full text-xs p-2.5 border border-red-200 bg-red-50/10 rounded-lg focus:ring-1 focus:ring-red-500 font-medium"></textarea>
            </div>

            <div class="bg-red-50 border border-red-100 p-3 rounded-xl flex items-start gap-2 text-red-900 leading-normal text-[11px]">
                <span>⚠️</span>
                <div>
                    <strong>Immutable Audit Notice:</strong> This action voids the loan, cancels any unpaid installment schedules, restores disbursed cash to the Loan Funding Reserve (if disbursed), and logs a permanent audit entry.
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="open = false" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition">
                    Cancel
                </button>
                <button type="submit" :disabled="submitting" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-2xs transition">
                    <span x-text="submitting ? 'Reversing...' : '💾 Post Reversal'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@endhasanyrole



<!-- Safe Data Injection Asset outside Alpine markup space boundaries -->
<script>
    // 🚀 READS THE COMPERED BACKEND DATA COLLECTION STREAM DIRECTLY FROM THE CONTROLLER
    window.chamaBorrowersList = @json($chamaBorrowersJson);
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('loanAmountRequestedInputField');
        const limitBanner = document.getElementById('eligibilityLimitBannerCard');
        const limitDisplay = document.getElementById('eligibilityLimitSpanText');
        const riskAlert = document.getElementById('frontendMultiplierViolationAlert');
        const activeLoanBanner = document.getElementById('activeLoanLiabilityRiskBanner'); // 🚀 NEW BANNER ELEMENT
        const submitBtn = document.getElementById('primarySubmitLoanFormButton');

        let currentActiveLimit = 0;
        let isProfileSelected = false;
        let memberHasActiveLoanFlag = false; // Tracks active running debt state

        // Catch the window event fired by Alpine selection triggers
        window.addEventListener('loan-multiplier-sync', function(e) {
            currentActiveLimit = parseFloat(e.detail.limit) || 0;
            memberHasActiveLoanFlag = e.detail.hasActive; // Read the boolean state directly
            isProfileSelected = true;

            // 1. Reset alert panels states
            activeLoanBanner.classList.add('hidden');
            limitBanner.classList.add('hidden');

            // 2. Trigger appropriate UI feedback banner based on database status
            if (memberHasActiveLoanFlag) {
                activeLoanBanner.classList.remove('hidden');
            } else {
                limitDisplay.textContent = 'KES ' + currentActiveLimit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                limitBanner.classList.remove('hidden');
            }

            evaluateVettingParameters();
        });

        function evaluateVettingParameters() {
            const typedAmount = parseFloat(amountInput.value) || 0;
            
            // 🚀 REFACTORED WORKSPACE GATEWAY PROTECTION RULE:
            // Locks form submissions if the member is over limit OR holds an active loan balance [source: 2].
            if (isProfileSelected && (memberHasActiveLoanFlag || typedAmount > currentActiveLimit)) {
                
                if (typedAmount > currentActiveLimit && !memberHasActiveLoanFlag) {
                    riskAlert.classList.remove('hidden');
                } else {
                    riskAlert.classList.add('hidden');
                }

                submitBtn.disabled = true;
                submitBtn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                submitBtn.classList.add('bg-gray-300', 'text-gray-400', 'cursor-not-allowed', 'opacity-40');
            } else {
                riskAlert.classList.add('hidden');
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-300', 'text-gray-400', 'cursor-not-allowed', 'opacity-40');
                submitBtn.classList.add('bg-blue-600', 'hover:bg-blue-700');
            }
        }

        if (amountInput) {
            amountInput.addEventListener('input', evaluateVettingParameters);
        }
    });
</script>

@endsection
