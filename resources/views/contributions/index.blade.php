@extends('layouts.erp')

@section('title', 'Contributions Desk')

@section('content')

<div class="space-y-6">



    <!-- ========================================== -->
    <!-- 🏛️ GLOBAL TOP ERP STICKY BANNER BAR (RESTORED) -->
    <!-- ========================================== -->
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Contributions Counter Workspace
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Central ledger space for processing real-time member transaction deposits, generating master receipts, and viewing compliance parameters.
            </p>
        </div>
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg">
            Active Fiscal Month: {{ now()->format('F Y') }}
        </div>
    </div>

    
    <!-- ========================================== -->
    <!-- 📊 THE SUMMARY STATISTICS BANNER -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Card 1: Monthly Collections Total Balance -->
        <div class="bg-white p-4 rounded-xl shadow border-l-4 border-blue-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">This Month's Collections</p>
            <h3 class="text-base font-black text-gray-800 mt-0.5">KES {{ number_format($monthlyTotal ?? 0, 2) }}</h3>
        </div>

        <!-- Card 2: Cumulative Capital Pool -->
        <div class="bg-white p-4 rounded-xl shadow border-l-4 border-green-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Cumulative Funds</p>
            <h3 class="text-base font-black text-green-600 mt-0.5">KES {{ number_format($totalContributions ?? 0, 2) }}</h3>
        </div>

                <!-- Card 3: Members Paid (Current Month Click Link) -->
        <a href="{{ route('contributions.schedules', ['status' => 'paid']) }}" 
           class="bg-white p-4 rounded-xl shadow border-l-4 border-indigo-500 hover:shadow-md hover:border-indigo-600 transition block group">
            <div class="flex justify-between items-start">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider group-hover:text-indigo-600 transition">Members Paid</p>
                <span class="text-indigo-500 font-bold text-[10px] group-hover:underline">View →</span>
            </div>
            <h3 class="text-base font-black text-gray-800 mt-0.5">{{ $paidCount ?? 0 }} Paid</h3>
        </a>

        <!-- Card 4: Pending Deficit Accounts (Current Month Default Click Link) -->
        <a href="{{ route('contributions.schedules', ['status' => 'pending']) }}" 
           class="bg-white p-4 rounded-xl shadow border-l-4 border-amber-500 hover:shadow-md hover:border-amber-600 transition block group">
            <div class="flex justify-between items-start">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider group-hover:text-amber-600 transition">Pending Deficit Accounts</p>
                <span class="text-amber-500 font-bold text-[10px] group-hover:underline">View →</span>
            </div>
            <h3 class="text-base font-black text-amber-600 mt-0.5">{{ $pendingCount ?? 0 }} Pending</h3>
        </a>


    </div>

    @if(session('import_errors'))
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-900 space-y-1.5">
            <div class="font-bold flex items-center gap-1.5">⚠️ Contribution Import Row Notes ({{ count(session('import_errors')) }} items):</div>
            <ul class="list-disc list-inside space-y-0.5 text-[11px] max-h-40 overflow-y-auto font-mono">
                @foreach(session('import_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <!-- MAIN ACTIVE ACTIONS AND LOGS WORKSPACE GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
        
        <!-- 📝 LEFT COLUMN: DRAFT NEW CONTRIBUTION FORM -->
        <div class="lg:col-span-1 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Record Member Contribution</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Post monthly deposits or allocate back-payment funds to ledger timelines.</p>
            </div>

            

            <form method="POST" action="{{ route('contributions.store') }}" class="p-5 space-y-4"
                x-data="{ submitting: false, contribType: '{{ old('type', request('type', 'monthly')) }}' }"
                @submit="submitting = true">

                @csrf

                @php
                    $preselectedBorrower = request('borrower_id')
                        ? collect($autocompleteBorrowers)->firstWhere('id', (int) request('borrower_id'))
                        : null;
                @endphp
                <!-- HIGH-SCALE AUTOCOMPLETE SEARCH COMPONENT -->
                <div x-data="{
                        searchQuery: @js($preselectedBorrower['name'] ?? ''),
                        selectedId: @js($preselectedBorrower['id'] ?? ''),
                        openDropdown: false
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
                            placeholder="🔍 Type Name or Phone to filter profiles instantly..." 
                            class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-white text-gray-800"
                        >
                        <input type="hidden" name="borrower_id" :value="selectedId" required>
                    </div>

                    <div x-show="openDropdown && searchQuery.length > 0" x-cloak class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-52 overflow-y-auto divide-y divide-gray-100">
                        <div class="flex flex-col w-full">
                            <!-- 🚀 UPDATED SEGMENT: Evaluates borrower_status === 'active' condition directly inside the search pipeline array -->
                            <template x-for="item in window.chamaBorrowersList.filter(b => 
                                b.borrower_status === 'active' && (
                                    (b.name && b.name.toLowerCase().includes(searchQuery.toLowerCase())) || 
                                    (b.phone && String(b.phone).includes(searchQuery))
                                )
                            )" :key="item.id">
                                <button type="button" @mousedown="selectedId = item.id; searchQuery = item.name; openDropdown = false;" class="w-full text-left p-2.5 text-xs hover:bg-blue-50 bg-white border-0 flex justify-between items-center transition duration-100">
                                    <span class="font-semibold text-gray-800" x-text="item.name"></span>
                                    <span class="text-[10px] text-gray-400 font-mono" x-text="item.phone ? '📞 ' + item.phone : 'No Phone'"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                


                              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                      <label class="block text-xs font-semibold text-gray-600 mb-1">Payment Date *</label>
                      <input type="date" name="contribution_date" value="{{ old('contribution_date', date('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500" required>
                  </div>
                  <div>
                      <label class="block text-xs font-semibold text-gray-600 mb-1">Deposit Size (KES) *</label>
                      <input name="amount" type="number" step="0.01" value="{{ old('amount', request('amount')) }}" required placeholder="e.g. 1500" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                  </div>
              </div>

              @if(request('period'))
                  <div x-data="{ customPeriod: '{{ request('period') }}' }" x-show="customPeriod !== '' && contribType === 'monthly'"
                       class="bg-indigo-50 border border-indigo-200 rounded-lg p-2.5 flex items-center justify-between gap-2 text-xs">
                      <div class="flex items-center gap-2">
                          <span class="font-bold text-indigo-800">🎯 Targeted Arrears Period:</span>
                          <input type="month" name="period" :disabled="customPeriod === '' || contribType !== 'monthly'" x-model="customPeriod" class="border border-indigo-300 rounded px-2 py-0.5 text-xs font-mono font-bold bg-white text-indigo-900">
                      </div>
                      <button type="button" @click="customPeriod = ''" class="text-indigo-500 hover:text-indigo-800 font-bold text-sm leading-none" title="Clear targeted period">&times;</button>
                  </div>
              @endif



                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Contribution Type *</label>
                        <select name="type" x-model="contribType" required class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                            <option value="monthly">Monthly Contribution</option>
                            <option value="registration">New Member Registration</option>
                            <option value="welfare">Special Welfare / Harambee Fund</option>
                            <option value="penalty">Penalty Resolution Payment</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Transaction Reference Code (Optional)</label>
                        <input name="transaction_code" type="text" placeholder="e.g. QX7892JK4" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Treasurer Processing Notes / Comments</label>
                    <textarea 
                        name="notes" 
                        rows="2" 
                        placeholder="Add specific comments regarding this deposit payment text here..." 
                        class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 shadow-2xs"
                    ></textarea>
                </div>


                <div x-show="contribType === 'monthly'" x-transition class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="clear_historical_arrears" value="1" class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <div class="text-xs">
                            <span class="font-bold text-gray-700">Clear Pre-Enrollment Arrears</span>
                            <p class="text-[10px] text-gray-400 leading-normal mt-0.5">Check this box ONLY if the member is voluntarily purchasing older historical ledger shares from before their official registration date.</p>
                        </div>
                    </label>
                </div>


                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" :disabled="submitting" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-6 py-2.5 rounded-xl transition shadow-3xs">
                        <span x-text="submitting ? 'Recording Deposit...' : '🚀 Record Deposit Receipt'"></span>
                    </button>
                </div>
            </form>

                        <!-- 📥 BULK CSV HISTORICAL CONTRIBUTIONS IMPORT CARD -->
            <div class="bg-white rounded-xl shadow border border-gray-100 overflow-visible" x-data="{ showContribGuide: false }">
                <div class="p-4 bg-slate-900 text-white rounded-t-xl flex items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <h3 class="font-bold text-xs uppercase tracking-wider">Bulk CSV Contributions Import</h3>
                            <!-- Interactive CSV Column Guide Tooltip -->
                            <div class="relative inline-block" @mouseenter="showContribGuide = true" @mouseleave="showContribGuide = false">
                                <button type="button" @click="showContribGuide = !showContribGuide"
                                        aria-label="Contributions CSV Guide"
                                        class="w-4 h-4 rounded-full bg-blue-500/30 hover:bg-blue-500 text-blue-200 hover:text-white border border-blue-400/40 text-[10px] font-black flex items-center justify-center transition">
                                    ?
                                </button>

                                <div x-show="showContribGuide" x-cloak x-transition
                                     class="absolute left-0 top-6 z-50 w-72 sm:w-80 bg-slate-800 text-white border border-slate-700 rounded-xl shadow-xl p-3.5 text-[11px] leading-relaxed space-y-2">
                                    <div class="flex items-center justify-between border-b border-slate-700 pb-1.5">
                                        <span class="font-bold text-blue-300 uppercase tracking-wider text-[10px]">Contributions CSV Column Guide</span>
                                        <button type="button" @click="showContribGuide = false" class="text-slate-400 hover:text-white font-bold">&times;</button>
                                    </div>
                                    <div>
                                        <span class="text-emerald-400 font-bold block text-[10px] uppercase">Required Headers:</span>
                                        <p class="font-mono text-[10px] text-slate-200 mt-0.5">phone_number (e.g. 0712345678), contribution_date (YYYY-MM-DD), amount</p>
                                    </div>

                                    <div>
                                        <span class="text-amber-300 font-bold block text-[10px] uppercase">Optional Headers:</span>
                                        <p class="font-mono text-[10px] text-slate-300 mt-0.5">period (YYYY-MM), type (monthly / registration / welfare / penalty), transaction_code, notes</p>
                                    </div>
                                    <div class="bg-slate-900/80 p-2 rounded-lg text-[10px] text-slate-300 border border-slate-700/60">
                                        💡 <strong>Historical Policy Aware:</strong> Each row uses the policy rate active for its <code class="text-blue-300">period</code>, and duplicate <code class="text-blue-300">transaction_code</code> entries are skipped automatically.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-300 mt-0.5">Upload historical Excel/CSV deposits in chronological order.</p>
                    </div>
                    <a href="{{ route('contributions.import.template') }}"
                       class="bg-white/10 hover:bg-white/20 text-white font-bold text-[10px] px-2.5 py-1.5 rounded-lg border border-white/20 transition whitespace-nowrap">
                        📄 Sample CSV
                    </a>
                </div>

                <form method="POST" action="{{ route('contributions.import') }}" enctype="multipart/form-data" class="p-5 space-y-3" x-data="{ uploading: false }" @submit="uploading = true">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Select CSV File (.csv) *</label>
                        <input type="file" name="csv_file" accept=".csv,text/csv" required
                               class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-gray-50 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-[10px] text-gray-400 mt-1">Sort rows oldest-to-newest before saving as <strong>CSV (Comma delimited)</strong>.</p>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="submit" :disabled="uploading"
                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow transition">
                            <span x-text="uploading ? 'Importing Contributions...' : '📤 Upload & Post Historical CSV'"></span>
                        </button>
                    </div>
                </form>
            </div>

        </div>

        
                <!-- 🗂️ RIGHT COLUMN: HISTORICAL CONTRIBUTIONS LEDGER LIST -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Recent Contributions Log Ledger</h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">Archived directory tracking issued master receipts and historical split logs.</p>
                </div>

                <!-- 🔍 SEARCH & TYPE FILTER BAR -->
                <form method="GET" action="{{ route('contributions.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full xl:w-auto">
                    
                    <!-- Type Filter Dropdown -->
                    <select 
                        name="type_filter" 
                        onchange="this.form.submit()"
                        class="border border-gray-300 rounded-lg px-2.5 py-1.5 text-xs focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-700 font-medium"
                    >
                        <option value="">All Types</option>
                        <option value="monthly" {{ request('type_filter') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="registration" {{ request('type_filter') === 'registration' ? 'selected' : '' }}>Registration</option>
                        <option value="welfare" {{ request('type_filter') === 'welfare' ? 'selected' : '' }}>Welfare</option>
                        <option value="penalty" {{ request('type_filter') === 'penalty' ? 'selected' : '' }}>Penalty</option>
                    </select>

                    <!-- Search Input -->
                    <div class="relative flex-1 sm:w-56">
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Receipt, ref code, or member..." 
                            class="w-full border border-gray-300 rounded-lg pl-3 pr-7 py-1.5 text-xs focus:ring-blue-500 focus:border-blue-500 bg-white text-gray-800"
                        >
                        @if(request('search') || request('type_filter'))
                            <a href="{{ route('contributions.index') }}" 
                               title="Reset filters"
                               class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 font-bold text-sm leading-none">
                                &times;
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs px-3 py-1.5 rounded-lg transition shadow-2xs whitespace-nowrap">
                        Filter
                    </button>
                </form>
            </div>



            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Receipt No.</th>
                            <th class="px-4 py-3 text-left">Ref Code</th>
                            <th class="px-4 py-3 text-left">Member Name</th>
                            <th class="px-4 py-3 text-left">Transaction Date</th>
                            <th class="px-4 py-3 text-right">Total Deposited</th>
                            <th class="px-4 py-3 text-center">Actions Desk</th> <!-- 🚀 CLEAN ACTIONS HEADER -->
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                                                @forelse($contributions as $item)
                            @php
                                $typeStyles = [
                                    'monthly'      => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'registration' => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'welfare'      => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'penalty'      => 'bg-amber-50 text-amber-700 border-amber-200',
                                ];
                                $badgeClass = $typeStyles[$item->type] ?? 'bg-gray-100 text-gray-600 border-gray-200';
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition {{ $item->is_reversed ? 'bg-red-50/30' : '' }}">
                                <td class="px-4 py-3.5 font-bold font-mono text-gray-500">
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $item->receipt_no ?? '-' }}</span>
                                        @if($item->is_reversed)
                                            <span class="text-[8px] bg-red-100 text-red-700 font-black px-1 rounded uppercase tracking-wide border border-red-200">VOID</span>
                                        @endif
                                    </div>
                                    <span class="inline-block mt-1 font-sans text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded border {{ $badgeClass }}">
                                        {{ $item->type ?? 'monthly' }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 font-mono text-slate-700 font-bold uppercase text-[11px]">
                                    {{ $item->transaction_code ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-gray-800">{{ $item->borrower->full_name ?? 'Chama Member' }}</td>
                                <td class="px-4 py-3.5 text-gray-600 font-medium">
                                    {{ \Carbon\Carbon::parse($item->contribution_date)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-black {{ $item->is_reversed ? 'text-red-500 line-through' : 'text-green-600' }}">
                                    KES {{ number_format($item->amount, 2) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-3">
                                        
                                        <!-- 🚀 ACTION 1: PRINT MASTER RECEIPT ICON (Textless) -->
                                        <a href="{{ route('contributions.receipt', $item->id) }}" target="_blank" class="text-slate-500 hover:text-slate-800 p-1.5 rounded-lg hover:bg-gray-100 transition shadow-3xs border border-gray-100 flex items-center justify-center" title="Print Master Receipt">
                                            <svg xmlns="http://w3.org" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>

                                        @if($item->is_reversed)
                                            <!-- Voided State Placeholder -->
                                            <span class="text-red-500 font-black cursor-not-allowed text-[11px] font-sans" title="This transaction has been voided">🛇</span>
                                        @else
                                            @hasanyrole('admin|treasurer')
                                                <!-- 🚀 ACTION 2: REVERSAL INPUT MODAL CONTAINER DESK (Alpine Powered) -->
                                                <div x-data="{ openModal: false }" class="inline-block">
                                                    
                                                    <!-- Icon Button to Trigger Pop-up Modal -->
                                                    <button type="button" @click="openModal = true" class="text-red-500 hover:text-red-700 hover:bg-red-50 p-1.5 rounded-lg transition border border-red-100 flex items-center justify-center shadow-3xs" title="Reverse Transaction Voucher">
                                                        <svg xmlns="http://w3.org" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0019 16V8a1 1 0 00-1.6-.8l-5.334 4z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0011 16V8a1 1 0 00-1.6-.8l-5.334 4z" />
                                                        </svg>
                                                    </button>

                                                    <!-- The Modal Backdrop Overlay Layer -->
                                                    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-black/50 backdrop-blur-2xs p-4" x-transition.opacity>
                                                        
                                                        <!-- The Interactive Modal Form Window Box -->
                                                        <div @click.away="openModal = false" class="bg-white rounded-2xl border border-gray-100 shadow-2xl w-full max-w-md overflow-hidden text-left font-sans animate-fadeIn">
                                                            <div class="p-4 bg-slate-900 text-white flex justify-between items-center font-bold text-xs uppercase tracking-wider">
                                                                <span>🛑 Initiate Transaction Reversal Adjustment</span>
                                                                <button type="button" @click="openModal = false" class="text-slate-400 hover:text-white font-bold text-sm leading-none">&times;</button>
                                                            </div>

                                                            <form method="POST" action="{{ route('contributions.reverse', $item->id) }}" class="p-5 space-y-4">
                                                                @csrf
                                                                <div class="bg-gray-50 border p-3 rounded-xl text-[11px] text-gray-600 leading-normal font-medium space-y-1">
                                                                    <div><strong class="text-gray-400 font-semibold">Voucher Target:</strong> {{ $item->receipt_no }}</div>
                                                                    <div><strong class="text-gray-400 font-semibold">Member Profile:</strong> {{ $item->borrower->full_name ?? 'Chama Member' }}</div>
                                                                    <div><strong class="text-gray-400 font-semibold">Gross Amount:</strong> KES {{ number_format($item->amount, 2) }}</div>
                                                                </div>

                                                                <div>
                                                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">Mandatory Reversal Rationale Reason *</label>
                                                                    <textarea name="reversal_reason" rows="3" required placeholder="Type the specific reason why this transaction is being voided from the active accounts books..." class="w-full text-xs p-2.5 border border-red-200 bg-red-50/10 rounded-lg focus:ring-1 focus:ring-red-500 font-medium shadow-3xs"></textarea>
                                                                </div>

                                                                <div class="bg-red-50 border border-red-100 p-3 rounded-xl flex items-start gap-2 text-red-900 leading-normal text-[11px]">
                                                                    <span>⚠</span>
                                                                    <div><strong>Immutable Accounting Operation Notice:</strong> This will post balanced negative entries downstream across your accounts. This action is irreversible.</div>
                                                                </div>

                                                                <div class="pt-2 flex justify-end gap-2 text-xs font-bold">
                                                                    <button type="button" @click="openModal = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50 text-gray-600 transition">Cancel</button>
                                                                    <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-3xs transition">💾 Post Reversal</button>
                                                                </div>
                                                            </form>
                                                        </div>

                                                    </div> <!-- Closes Backdrop Layer -->
                                                </div> <!-- Closes Alpine Component Container -->
                                            @else
                                                <span class="text-gray-300 font-normal">🛇</span>
                                            @endhasanyrole
                                        @endif

                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-400 italic">No contribution receipts recorded inside system files.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($contributions->hasPages())
                <div class="p-3 border-t bg-gray-50/50">
                    {{ $contributions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>


<!-- SAFE DATA INJECTION LAYER SHIELD OUTSIDE MARKSPACE -->
<script>
    // 🚀 FIXED: Reads a pre-built clean array from the controller to avoid parsing errors
    window.chamaBorrowersList = @json($autocompleteBorrowers);
</script>



@endsection
