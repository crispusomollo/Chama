@extends('layouts.erp')

@section('title', 'Advanced Members Management Desk')

@section('content')
<div class="space-y-6" x-data="{ selectedMember: null }">

    <!-- ========================================== -->
    <!-- 🧭 ADVANCED CONTROLS & EXPORT PORTAL ROW   -->
    <!-- ========================================== -->
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row items-center justify-between gap-4">
        
        <!-- Advanced Text Filter Form Box -->
        <form method="GET" action="{{ route('borrowers.master_register') }}" class="flex flex-col sm:flex-row gap-3 items-end w-full sm:w-auto flex-1">
            <div class="w-full sm:w-72">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Advanced Profile Search Filter</label>
                <input name="search" value="{{ request('search') }}" placeholder="Search name, phone number, national ID..." class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 bg-gray-50 text-gray-700 font-medium">
            </div>
            <button type="submit" class="bg-slate-800 hover:bg-black text-white font-bold text-xs px-4 py-2 rounded-lg transition h-8 flex items-center">
                🔍 Filter View
            </button>
            @if(request('search'))
                <a href="{{ route('borrowers.master_register') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs border p-2 rounded-lg transition h-8 flex items-center">
                    🔄 Reset
                </a>
            @endif
        </form>

        <!-- PDF DIRECTORY ACTION BUTTON ROUTED SECURELY HERE -->
        <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
            <a href="{{ route('borrowers.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition">
                + Add a Member
            </a>
            <a href="{{ route('borrowers.export.pdf', request()->query()) }}" target="_blank" class="bg-red-600 hover:bg-black text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow transition flex items-center gap-1.5">
                🖨️ Download Register
            </a>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MAIN ACTIONS SPLIT GRID METRICS PANEL      -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
        
        <!-- DIRECTORY ROSTER DATATABLE REGISTER (Takes up 2/3 space) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Members Management Directory Register</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Click on any member row block entry below to execute active dossier administrative files lookup.</p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left" width ="25%">Chama Profile Name</th>
                            <th class="px-4 py-3 text-left">National ID / PIN</th>
                            <th class="px-4 py-3 text-left">Contact Mobile</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Credit Rating</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($borrowers as $b)
                            <!-- 🚀 DYNAMIC ROW INTERFACES: Automatically applies 40% opacity, strike-through, and desaturates row if membership state equals 'inactive' -->
                            <tr 
                                @click="selectedMember = {{ json_encode($b) }}"
                                :class="[
                                    selectedMember && selectedMember.id == '{{ $b['id'] }}' ? 'bg-blue-50/50 font-semibold border-l-4 border-blue-600' : 'hover:bg-gray-50/50 cursor-pointer',
                                    '{{ $b['borrower_status'] }}' === 'inactive' ? 'opacity-40 bg-gray-50/50 line-through saturate-50 select-none' : ''
                                ]"
                                class="transition-all"
                            >
                                <td class="px-4 py-3.5 font-bold text-gray-800">
                                    <div class="flex items-center gap-2">
                                        <span>👤 {{ $b['full_name'] }}</span>
                                        <!-- Inline Mini Terminated Indicator Badge -->
                                        @if($b['borrower_status'] === 'inactive')
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[8px] font-extrabold bg-red-100 text-red-700 uppercase tracking-widest no-underline">Exited</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 font-mono text-gray-500 font-semibold">{{ $b['tax_id'] }}</td>
                                <td class="px-4 py-3.5 font-mono text-gray-600"> {{ $b['phone'] }}</td>

                                <td class="px-4 py-3.5 text-center">
                @if($b['borrower_status'] === 'active')
                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono border shadow-3xs bg-green-50 text-green-700 border-green-200">
                        active
                    </span>
                @else
                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono border shadow-3xs bg-red-50 text-red-700 border-red-200">
                        inactive
                    </span>
                @endif
            </td>


                                
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold tracking-wide bg-gray-100 text-gray-700 border border-gray-200 font-mono">
                                        {{ $b['credit_status'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No registered member files found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 bg-gray-50 border-t border-gray-100 text-xs font-semibold text-gray-600">
            <!-- Appends matching dynamic search context filters parameters directly across split link items pages -->
            {{ $paginatedMembers->appends(request()->query())->links() }}
        </div>
        </div>

        <!-- 📑 RIGHT COLUMN: DOSSIER INSPECTOR SIDE-PANEL CARD (Takes up 1/3 space) -->
        <div class="lg:col-span-1">
            <div x-show="!selectedMember" class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-8 text-center text-gray-400 text-xs">
                <span class="text-2xl block mb-2">👥</span>
                <strong>No Profile Selected</strong>
                <p class="mt-1 text-[11px] leading-normal text-gray-400">Click on any member row inside the left directory to view full transaction timelines and open profile edits.</p>
            </div>

            <div x-show="selectedMember" x-cloak class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden space-y-4 p-5 animate-fadeIn">
                <div class="border-b pb-3 flex justify-between items-start">
                    <div>
                        <!-- 🚀 FIXED SIDE-BAR ACCESSOR: Targets .full_name from backend payload array correctly -->
                        <h4 class="font-bold text-gray-800 text-sm" x-text="selectedMember ? selectedMember.full_name : ''"></h4>
                        <p class="text-[10px] text-gray-400 font-medium uppercase mt-0.5 tracking-wider">Chama Membership Dossier file</p>
                    </div>
                    <button @click="selectedMember = null" class="text-gray-400 hover:text-gray-600 font-bold text-base leading-none">&times;</button>
                </div>

                <div class="space-y-2.5 text-xs border-b pb-4">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Contact Mobile:</span>
                        <span class="font-mono text-gray-800" x-text="selectedMember ? selectedMember.phone : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Email Address:</span>
                        <span class="font-medium text-gray-700" x-text="selectedMember ? selectedMember.email : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">National ID/PIN:</span>
                        <span class="font-mono text-gray-700" x-text="selectedMember ? selectedMember.tax_id : ''"></span>
                    </div>
                    
                    <!-- 🚀 OPERATIONAL STATUS BADGE (ACTIVE / INACTIVE LIFE CYCLES) -->
                    <div class="flex justify-between items-center py-0.5">
                        <span class="text-gray-400">Membership Status:</span>
                        <span :class="selectedMember && selectedMember.borrower_status === 'active' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200'" 
                              class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider border font-mono" 
                              x-text="selectedMember ? selectedMember.borrower_status : 'INACTIVE'">
                        </span>
                    </div>

                                        <!-- BACKGROUND RISK ENGINE RAW POINT TEXT SUMMARY -->
                    <div class="flex justify-between items-center py-0.5">
                        <span class="text-gray-400">Credit Risk Rating:</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold tracking-wide bg-gray-100 text-gray-700 border border-gray-200 font-mono" 
                              x-text="selectedMember ? selectedMember.credit_status : ''">
                        </span>
                    </div>

                    <div class="flex justify-between pt-1">
                        <span class="text-gray-400">Official Enrollment Date:</span>
                        <span class="font-bold text-gray-800" x-text="selectedMember ? selectedMember.join_date : ''"></span>
                    </div>
                </div>

                <div class="flex flex-col text-xs space-y-1.5">
                    <a :href="selectedMember ? selectedMember.show_url : '#'" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold p-2.5 rounded-lg text-center transition shadow-3xs flex items-center justify-center gap-1.5">
                        🔍 Open Member Financial Profile
                    </a>
                    
                                        @hasanyrole('admin|secretary')
                    <!-- 1. GENERAL OPERATIONAL MANAGEMENT LINKS (ALWAYS COMPILING) -->
                    <a :href="selectedMember ? selectedMember.edit_url : '#'" class="w-full bg-white hover:bg-gray-50 text-gray-700 font-semibold p-2 border border-gray-200 rounded-lg text-center transition flex items-center justify-center gap-1.5 shadow-3xs">
                        ⚙️ Edit Profile Credentials
                    </a>

                    <!-- 🚀 A. ACTIVE WORKFLOW INTERFACES: Displays options side-by-side if the profile is currently active -->
                                        <!-- 🚀 A. ACTIVE WORKFLOW INTERFACES: Point each button to its own unique destination route asset page -->
                    <template x-if="selectedMember && selectedMember.borrower_status === 'active'">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-1.5 w-full">
                            <!-- 🔍 Button 1: Routes cleanly to your preview page file layout -->
                            <a :href="selectedMember ? '/borrowers/' + selectedMember.id + '/exit-preview' : '#'" 
                               class="bg-slate-900 hover:bg-black text-white font-bold p-2.5 rounded-lg text-center transition flex items-center justify-center gap-1 text-[11px] shadow-sm">
                                🔍 View Exit Preview
                            </a>

                            <!-- 📋 Button 2: Routes cleanly to your new multi-column voucher balance sheet layout -->
                            <a :href="selectedMember ? '/borrowers/' + selectedMember.id + '/exit-voucher' : '#'" 
                               class="bg-red-600 hover:bg-red-700 text-white font-bold p-2.5 rounded-lg text-center transition flex items-center justify-center gap-1 text-[11px] shadow-sm">
                                📋 Open Exit Voucher
                            </a>
                        </div>
                    </template>


                    <!-- 🚀 B. TERMINATED SYSTEM ACCOUNT CHANNELS: Displays if the profile is inactive -->
                    <template x-if="selectedMember && selectedMember.borrower_status === 'inactive'">
                        <div class="space-y-2 mt-1.5 w-full">
                            <!-- Inactive Notice Card Blocker -->
                            <div class="p-3 bg-red-50/50 border border-red-100 rounded-lg text-center text-red-700 text-[10px] font-bold leading-normal shadow-3xs">
                                ⚠️ ACCOUNT LIQUIDATED & CLOSED<br>
                                This membership profile has been formally terminated. Financial ledger parameters are frozen to preserve historical audit balances.
                            </div>

                            <!-- 🖨️ Added: Dynamic Legal Clearance Certificate PDF Downloader Action Button Shortcut -->
                            <a :href="selectedMember ? '/borrowers/' + selectedMember.id + '/exit-pdf' : '#'" 
                               class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold p-2.5 rounded-lg text-center transition flex items-center justify-center gap-1.5 shadow-sm text-xs">
                                🖨️ Download Clearance Certificate PDF
                            </a>
                        </div>
                    </template>
                    @endhasanyrole


                </div>
            </div> 
        </div>

    </div>
</div>
@endsection

