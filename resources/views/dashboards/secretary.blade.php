@extends('layouts.erp')

@section('title', 'Secretary Secretariat Workspace')

@section('content')
<div class="space-y-6 animate-fadeIn">

    {{-- 1. HEADER BRANDING HUB --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-5 rounded-xl shadow border border-gray-100">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs bg-blue-50 text-blue-700 font-bold px-2.5 py-0.5 rounded-full border border-blue-200">Secretariat Clearance</span>
                <span class="text-xs text-gray-400 font-mono">ID: SECRETARY-DESK-01</span>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mt-1">Secretary Administration Console</h2>
            <p class="text-xs text-gray-500 mt-0.5">Enroll new members, edit system registry listings, and review incoming social welfare claim application forms.</p>
        </div>
        <span class="text-2xl font-mono bg-blue-900 border border-blue-800 p-2 rounded-xl text-white font-black tracking-wider shadow-sm">SECRETARY</span>
    </div>

    {{-- 2. HIGH-DENSITY METRICS CARDS GRID --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 font-sans font-bold text-gray-800">
        
        <!-- CARD A: WELFARE CLAIMS INCOMING -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[100px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Pending Welfare Files</span>
            <div class="mt-1">
                <h2 class="text-2xl font-black text-blue-600 font-mono">{{ $pendingWelfareClaims->count() }} Applications</h2>
                <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; Social relief grant claims awaiting validation and structural board review.</p>
            </div>
        </div>

        <!-- CARD B: RECENT ENROLLMENTS -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[100px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Recent Roster Enrollments</span>
            <div class="mt-1">
                <h2 class="text-2xl font-black text-slate-800 font-mono">{{ $recentRegistrations->count() }} Members</h2>
                <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; Fresh member profiles added to the master register during this period.</p>
            </div>
        </div>

        <!-- CARD C: SYSTEM TIME AND COMPLIANCE CHIP -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[100px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Secretariat Operational Status</span>
            <div class="mt-1 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-black text-green-600">Active Session</h2>
                    <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; System logs recording changes seamlessly.</p>
                </div>
                <span class="text-3xl">📝</span>
            </div>
        </div>

    </div>

    {{-- 3. INTERACTIVE ACTION QUEUES GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- LEFT PANELS (GRID SPAN 2): PENDING CLAIMS ACTIONS -->
        <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow border border-gray-100 space-y-4">
            <h3 class="text-sm font-bold text-gray-700 border-b border-gray-50 pb-2">Welfare Claims Needing Administrative Review</h3>
            <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                @forelse($pendingWelfareClaims as $claim)
                    <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl flex items-center justify-between text-xs font-semibold hover:bg-slate-100/50 transition">
                        <div>
                            <p class="text-gray-900 font-bold">Claim Request Amount: <span class="font-mono text-blue-600 font-black">{{ $currency }} {{ number_format($claim->amount, 2) }}</span></p>
                            <p class="text-gray-400 text-[10px] mt-0.5">Memo Notes: "{{ $claim->description ?? 'No tracking statement notes provided' }}"</p>
                        </div>
                        <a href="financials/welfare-claims" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition uppercase tracking-wider shadow-xs">
                            Vet Claim File
                        </a>
                    </div>
                @empty
                    <div class="text-center py-12 text-gray-400 font-medium text-xs italic">
                        <span>🕊️</span> <p class="mt-1">Zero welfare claims are currently pending review in the queue.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- RIGHT PANEL (GRID SPAN 1): RECENT REGISTERED PROFILES ROSTER -->
        <div class="lg:col-span-1 bg-white p-5 rounded-xl shadow border border-gray-100 space-y-4">
            <h3 class="text-sm font-bold text-gray-700 border-b border-gray-50 pb-2">Latest Roster Registrations</h3>
            <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                @forelse($recentRegistrations as $member)
                    <div class="p-3 bg-gray-50/50 border border-gray-100 rounded-xl flex flex-col gap-0.5 text-xs font-semibold">
                        <span class="text-gray-900 font-bold">{{ $member->firstname }} {{ $member->lastname }}</span>
                        <div class="flex justify-between items-center text-gray-400 text-[10px] font-medium mt-0.5">
                            <span>Phone: {{ $member->contact_no ?? 'N/A' }}</span>
                            <span class="font-mono text-[9px]">{{ $member->registration_date }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 italic text-center py-10 font-medium">No new member enrollments logged in this tracking slot.</p>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
