@extends('layouts.erp')

@section('title', 'Members')

@section('content')

    <div x-data="{
    tab: 'credit_vips',
    openModal: false,
    openEditModal: false,
    openViewModal: false,
    viewBorrower: {},
    editBorrower: {}
}" class="space-y-6">

    {{-- ==========================================================================
         🔥 PINNED HEADER WRAPPER: Locks only the main introduction banner ribbon
         ========================================================================== --}}
    <div class="sticky top-0 z-30 bg-gray-100 pt-1 pb-2 space-y-4 shadow-3xs">

        {{-- UNIFORM ERP MEMBERSHIP SYSTEM HUB HEADER BANNER --}}
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    Membership Management Control Desk
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Register fresh group participants, track credit score parameters, review profile statuses, and compile audit files.
                </p>
            </div>
            
            <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg text-right">
                Active Registry: {{ number_format(\App\Models\Borrower::count()) }} Members
            </div>
        </div>

    </div>

    {{-- ==========================================================================
         LOWER CONTENT AREA: 5 Shortcuts, 5 Tabs, and Data tables scroll smoothly here
         ========================================================================== --}}

    {{-- 1. UNIFORM 5-BUTTON DESK MENU UTILITY GRID MATRIX (SCROLLABLE) --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        
        <!-- Button 1: Popup Form Modal Trigger -->
        <button @click="openModal = true" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs p-4 rounded-xl text-center shadow-sm flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">👤</span> <span>New Member Enrolment</span>
        </button>
        
        <!-- Button 2: Direct Page Redirect to Master Downloads Desk -->
        <a href="{{ route('borrowers.master_register') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">🔍</span> <span>View Master Register</span>
        </a>
        
        <!-- Button 3: Redirect Link to Rankings Matrix -->
        <a href="{{ route('borrowers.rankings') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">📊</span> <span>Check Credit Scores</span>
        </a>
        
        <!-- Button 4: Direct Link to Registration Fees Ledger Clearance -->
        <a href="{{ route('contributions.ledger', ['type' => 'registration']) }}" 
           class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center shadow-sm border border-gray-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">🎟️</span> <span>Enrolment Fee Clearance</span>
        </a>
        
        <!-- Button 5: Social Emergency Welfare Desk Link Shortcut -->
        <a href="{{ route('welfare.index') }}" class="bg-gradient-to-br from-indigo-50 to-blue-50 hover:from-indigo-100 hover:to-blue-100 text-blue-900 font-bold text-xs p-4 rounded-xl text-center border border-blue-200 flex flex-col items-center justify-center gap-2 transition duration-200">
            <span class="text-xl">🤝</span> <span>Welfare Claims Portal</span>
        </a>

    </div>
    


    

    {{-- STANDARDIZED SEARCH FILTER MODULE --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h3 class="font-bold text-gray-700 text-sm">System Membership Register</h3>

        <form method="GET" class="flex gap-2 w-full md:w-auto">
            <input name="search"
                   value="{{ request('search') }}"
                   class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs focus:ring-1 focus:ring-blue-500 focus:border-blue-500 w-full md:w-64 font-medium"
                   placeholder="Search member name, phone or email...">

            <button class="bg-gray-800 hover:bg-black text-white font-bold text-xs px-4 py-1.5 rounded-lg transition">
                Search
            </button>
        </form>
    </div>

    {{-- REGISTRY REGISTRATION DATA DATA SHEET (STANDARDIZED REUSABLE TABLE) --}}
    <!-- 🔥 INTEGRATED YOUR COMPONENT MATRIX HOOKS SAFELY HERE -->
    <x-chama-table :headers="['Member Details', 'Contact Details', 'Contributions', 'Active Loans', 'Status Flag', 'Actions']">
        @forelse($borrowers as $b)
            <tr class="hover:bg-gray-50/60 transition">
                
                {{-- MEMBER COL --}}
                <td class="p-3.5">
                    <div class="font-bold text-gray-900 text-sm">
                        {{ $b->full_name }}
                    </div>
                    <div class="text-[11px] text-gray-400 font-medium mt-0.5">
                        Joined {{ $b->registration_date ? \Carbon\Carbon::parse($b->registration_date)->format('d M Y') : 'N/A' }}
                    </div>
                </td>

                {{-- CONTACT COL --}}
                <td class="p-3.5">
                    <div class="text-gray-800 font-medium">{{ $b->contact_no }}</div>
                    <div class="text-[11px] text-gray-400 mt-0.5 font-normal">{{ $b->email }}</div>
                </td>

                {{-- CONTRIBUTIONS COL --}}
                <td class="p-3.5 font-bold text-green-600 text-sm">
                    KES {{ number_format($b->contributions->sum('amount')) }}
                </td>

                {{-- ACTIVE LOANS COL --}}
                <td class="p-3.5 font-bold text-gray-800 text-center md:text-left">
                    {{ $b->loans()->whereIn('loan_status', ['active','ongoing','overdue'])->count() }}
                </td>

                {{-- STATUS BADGES --}}
                <td class="p-3.5">
                    @if($b->memberStatus() == 'ACTIVE')
                        <span class="bg-green-50 text-green-700 border border-green-200 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider">
                            ACTIVE
                        </span>
                    @elseif($b->memberStatus() == 'BORROWING')
                        <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider">
                            BORROWING
                        </span>
                    @elseif($b->memberStatus() == 'DELINQUENT')
                        <span class="bg-red-50 text-red-700 border border-red-200 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider animate-pulse">
                            DELINQUENT
                        </span>
                    @else
                        <span class="bg-gray-50 text-gray-600 border border-gray-200 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider">
                            INACTIVE
                        </span>
                    @endif
                </td>

                {{-- INTERACTIVE ACTION COMMAND TRIGGER CONTROLS --}}
                <td class="p-3.5 text-right">
                    <div class="flex justify-end items-center gap-1.5 text-[11px]">
                        
                        <a href="{{ route('borrowers.show', $b->id) }}"
                           class="bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 font-bold px-2.5 py-1 rounded-md transition shadow-xs">
                            View
                        </a>

                        <button type="button"
                            @click="openEditModal = true; editBorrower = {{ $b->toJson() }}"
                            class="bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-bold px-2.5 py-1 rounded-md transition shadow-xs">
                            Edit
                        </button>

                        <form action="{{ route('borrowers.destroy', $b->id) }}"
                              method="POST"
                              onsubmit="return confirm('Are you sure you want to completely remove this member from the register?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button class="bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 font-bold px-2.5 py-1 rounded-md transition shadow-xs">
                                Delete
                            </button>
                        </form>

                    </div>
                </td>

            </tr>
        @empty
            <tr>
                <td colspan="6" class="p-8 text-center text-gray-400 italic font-medium">
                    No matching member profiles registered in the system registry data matching parameters.
                </td>
            </tr>
        @endforelse
    </x-chama-table>

    {{-- PAGINATION LAYER FOOTER --}}
    <div class="pt-2">
        {{ $borrowers->links() }}
    </div>

    {{-- ALPINE POPUP MODALS LOGIC CONTAINER SLOTS --}}
    @include('borrowers.partials.modals')


    {{-- 🔥 3. IMPLEMENTED UNIFORM 5-TAB MEMBERSHIP LIFECYCLE SELECTION ROW (AT THE BOTTOM OF THE HUB) --}}
        <div class="flex flex-wrap gap-2 border-b border-gray-100 pb-2 text-xs font-bold text-gray-500 print:hidden">
        
        <!-- Tab 4: High-Score Credit VIPs -->
        <button @click="tab = 'credit_vips'" 
                :class="tab === 'credit_vips' ? 'border-b-2 border-indigo-600 text-indigo-600' : 'hover:text-gray-700'" 
                class="px-3 py-2 transition duration-200">
            ⭐ High-Score VIPs
        </button>
        
        <!-- Tab 1: All Registered Members Profile Base -->
        <button @click="tab = 'all'" 
                :class="tab === 'all' ? 'border-b-2 border-blue-600 text-blue-600' : 'hover:text-gray-700'" 
                class="px-3 py-2 transition duration-200">
            👥 All Registered Profiles ({{ number_format(\App\Models\Borrower::count()) }})
        </button>

        <!-- Tab 2: Active Running Debt Borrowers -->
        <button @click="tab = 'active_borrowers'" 
                :class="tab === 'active_borrowers' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'hover:text-gray-700'" 
                class="px-3 py-2 transition duration-200">
            🟢 Active Borrowers ({{ number_format(\App\Models\Borrower::whereHas('loans', function($q){ $q->whereIn('loan_status', ['active','ongoing','overdue']); })->count()) }})
        </button>

        <!-- Tab 3: Probationary Fresh Enrolments -->
        <button @click="tab = 'probationary'" 
                :class="tab === 'probationary' ? 'border-b-2 border-amber-500 text-amber-500' : 'hover:text-gray-700'" 
                class="px-3 py-2 transition duration-200">
            ⏳ Probationary Enrolments ({{ number_format(\App\Models\Borrower::where('registration_date', '>=', now()->subDays(90)->toDateString())->count()) }})
        </button>

        

        <!-- Tab 5: Inactive / Suspended Archive -->
        <button @click="tab = 'inactive'" 
                :class="tab === 'inactive' ? 'border-b-2 border-red-600 text-red-600' : 'hover:text-gray-700'" 
                class="px-3 py-2 transition duration-200">
            ⚪ Inactive / Suspended Accounts
        </button>

    </div>

        {{-- ==========================================================================
         TAB CONTENT SECTIONS LAYER (WIRING DIRECTLY TO YOUR 5 LIFECYCLE FILTERS)
         ========================================================================== --}}

    
    {{-- TAB PANEL 4: HIGH-SCORE CREDIT VIPS --}}
    <div x-show="tab === 'credit_vips'" class="space-y-3 animate-fadeIn" x-cloak>
        <x-chama-table :headers="['VIP Veteran Profile', 'Contact Number', 'Dynamic Credit Score', 'Accumulated Savings Estimates', 'Status Clearances']">
            @php $hasVips = false; @endphp
            @foreach($borrowers as $b)
                {{-- Filters profiles with exceptional financial scores over 75 --}}
                @if(($b->credit_score ?? 60) >= 75)
                    @php $hasVips = true; @endphp
                    <tr class="hover:bg-indigo-50/10 transition border-l-4 border-indigo-600 text-xs font-medium text-gray-700">
                        <td class="p-3.5 font-bold text-gray-900">⭐ {{ $b->firstname }} {{ $b->lastname }}</td>
                        <td class="p-3.5 font-mono">{{ $b->contact_no }}</td>
                        <td class="p-3.5 font-black text-indigo-700 font-mono">{{ $b->credit_score }} / 100</td>
                        <td class="p-3.5 text-green-600 font-bold">KES {{ number_format($b->contributions->sum('amount'), 2) }}</td>
                        <td class="p-3.5"><span class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-0.5 rounded-full text-[9px] font-black tracking-wider">EXCELLENT CREDIT RATING</span></td>
                    </tr>
                @endif
            @endforeach
            @if(!$hasVips)
                <tr><td colspan="5" class="p-8 text-center text-gray-400 italic font-medium">No member accounts currently clearing the 75+ credit tier threshold.</td></tr>
            @endif
        </x-chama-table>
    </div>

    {{-- TAB PANEL 1: ALL REGISTERED PROFILES BASE --}}
    <div x-show="tab === 'all'" class="space-y-3 animate-fadeIn">
        <x-chama-table :headers="['Member Profile Details', 'Contact Number', 'Email Address', 'Dynamic Credit Score', 'Account Status State', 'Actions Portal']">
            @forelse($borrowers as $b)
                <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700">
                    <td class="p-3.5 font-bold text-gray-900">👤 {{ $b->firstname }} {{ $b->lastname }}</td>
                    <td class="p-3.5 font-mono">{{ $b->contact_no }}</td>
                    <td class="p-3.5">{{ $b->email ?? 'N/A' }}</td>
                    <td class="p-3.5">
                        <span class="px-2 py-0.5 rounded font-black {{ ($b->credit_score ?? 0) >= 75 ? 'bg-green-50 text-green-700 border border-green-200' : (($b->credit_score ?? 0) >= 50 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-red-50 text-red-700 border border-red-200 animate-pulse') }}">
                            {{ $b->credit_score ?? 60 }} - STATUS
                        </span>
                    </td>
                    <td class="p-3.5">
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black border uppercase tracking-wider bg-blue-50 text-blue-700 border-blue-200">
                            REGISTERED
                        </span>
                    </td>
                    <td class="p-3.5 text-right font-bold text-[11px] space-x-1.5">
                        <button @click="openViewModal = true; viewBorrower = {{ json_encode($b) }}" class="text-blue-600 hover:underline">View</button>
                        <button @click="openEditModal = true; editBorrower = {{ json_encode($b) }}" class="text-amber-600 hover:underline">Edit</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-8 text-center text-gray-400 italic">No member profiles found in the registry system database.</td></tr>
            @endforelse
        </x-chama-table>
        <div class="pt-1 print:hidden">{{ $borrowers->links() }}</div>
    </div>

    {{-- TAB PANEL 2: ACTIVE RUNNING DEBT BORROWERS --}}
    <div x-show="tab === 'active_borrowers'" class="space-y-3 animate-fadeIn" x-cloak>
        <x-chama-table :headers="['Borrower Profile', 'Contact Number', 'Active Running Debt', 'Credit Risk Score', 'Portfolio Status', 'Action']">
            @php $hasActive = false; @endphp
            @foreach($borrowers as $b)
                {{-- Checks if this specific member has any active unpaid loans running --}}
                @if($b->loans()->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->count() > 0)
                    @php $hasActive = true; @endphp
                    <tr class="hover:bg-emerald-50/10 transition border-l-4 border-emerald-500 text-xs font-medium text-gray-700">
                        <td class="p-3.5 font-bold text-gray-900">🟢 {{ $b->firstname }} {{ $b->lastname }}</td>
                        <td class="p-3.5 font-mono">{{ $b->contact_no }}</td>
                        <td class="p-3.5 font-black text-red-600">KES {{ number_format($b->loans()->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'), 2) }}</td>
                        <td class="p-3.5 font-bold">{{ $b->credit_score ?? 60 }}</td>
                        <td class="p-3.5"><span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full text-[9px] font-black tracking-wider">SERVICING DEBT</span></td>
                        <td class="p-3.5 text-right font-bold text-[11px]">
                            <button @click="openViewModal = true; viewBorrower = {{ json_encode($b) }}" class="text-blue-600 hover:underline">View File</button>
                        </td>
                    </tr>
                @endif
            @endforeach
            @if(!$hasActive)
                <tr><td colspan="6" class="p-8 text-center text-gray-400 italic font-medium">Awesome! No member profiles are currently running active loan debt liabilities. 🎉</td></tr>
            @endif
        </x-chama-table>
    </div>

    {{-- TAB PANEL 3: PROBATIONARY FRESH ENROLMENTS --}}
    <div x-show="tab === 'probationary'" class="space-y-3 animate-fadeIn" x-cloak>
        <x-chama-table :headers="['New Enrolment Profile', 'Contact Number', 'Registration Date', 'Probation Period Timeline Status', 'Action Link']">
            @php $hasProbationary = false; @endphp
            @foreach($borrowers as $b)
                {{-- Isolates profiles enrolled within the last 90 calendar days --}}
                @if($b->registration_date && \Carbon\Carbon::parse($b->registration_date)->greaterThanOrEqualTo(now()->subDays(90)))
                    @php $hasProbationary = true; @endphp
                    <tr class="hover:bg-amber-50/10 transition border-l-4 border-amber-500 text-xs font-medium text-gray-700">
                        <td class="p-3.5 font-bold text-gray-900">⏳ {{ $b->firstname }} {{ $b->lastname }}</td>
                        <td class="p-3.5 font-mono">{{ $b->contact_no }}</td>
                        <td class="p-3.5 font-bold text-gray-500 font-mono">{{ $b->registration_date }}</td>
                        <td class="p-3.5"><span class="bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-[9px] font-black tracking-wider">PROBATION MATRIX ACTIVE</span></td>
                        <td class="p-3.5 text-right font-bold text-[11px]">
                            <button @click="openViewModal = true; viewBorrower = {{ json_encode($b) }}" class="text-blue-600 hover:underline">Verify Account</button>
                        </td>
                    </tr>
                @endif
            @endforeach
            @if(!$hasProbationary)
                <tr><td colspan="5" class="p-8 text-center text-gray-400 italic font-medium">No probationary entry profiles registered within the last 90 days.</td></tr>
            @endif
        </x-chama-table>
    </div>

    

    {{-- TAB PANEL 5: INACTIVE / SUSPENDED ACCOUNTS RESERVE --}}
    <div x-show="tab === 'inactive'" class="space-y-3 animate-fadeIn" x-cloak>
        <x-chama-table :headers="['Archived Member Name', 'Contact Number', 'Email Address', 'Account Security Lifecycle Status', 'Actions Desk']">
            @php $hasInactive = false; @endphp
            @foreach($borrowers as $b)
                {{-- Catch loop rows that fail active status criteria checks --}}
                @if(method_exists($b, 'memberStatus') && strtolower($b->memberStatus()) === 'inactive')
                    @php $hasInactive = true; @endphp
                    <tr class="hover:bg-red-50/10 transition border-l-4 border-red-600 text-xs font-medium text-gray-700">
                        <td class="p-3.5 font-bold text-gray-400">⚪ {{ $b->firstname }} {{ $b->lastname }}</td>
                        <td class="p-3.5 font-mono text-gray-400">{{ $b->contact_no }}</td>
                        <td class="p-3.5 text-gray-400">{{ $b->email ?? 'N/A' }}</td>
                        <td class="p-3.5"><span class="bg-red-50 text-red-700 border border-red-200 px-2.5 py-0.5 rounded-full text-[9px] font-black tracking-wider">SUSPENDED / INACTIVE</span></td>
                        <td class="p-3.5 text-right font-bold text-[11px]">
                            <button class="text-blue-600 hover:underline">Re-Activate Account</button>
                        </td>
                    </tr>
                @endif
            @endforeach
            @if(!$hasInactive)
                <tr><td colspan="5" class="p-8 text-center text-gray-500 font-bold bg-gray-50/40 py-6 border border-dashed rounded-xl border-gray-200">Excellent! All member profiles inside the current system register block are fully active! 🎉</td></tr>
            @endif
        </x-chama-table>
    </div>


</div>



@endsection
