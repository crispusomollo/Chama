@extends('layouts.erp')

@section('title', 'Members Control Registry')

@section('content')
<div class="space-y-6">

    <!-- ========================================== -->
    <!-- 🏛️ GLOBAL TOP ERP STICKY BANNER BAR -->
    <!-- ========================================== -->
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fadeIn">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Members Control Registry</h2>
            <p class="text-xs text-gray-500 mt-0.5">Onboard new profiles, initialize account timelines, and track active member registration states.</p>
        </div>
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg">
            Active Members Roll: {{ $borrowers->total() }} Profiles Registered
        </div>
    </div>

    @if(session('import_errors'))
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-900 space-y-1.5">
            <div class="font-bold flex items-center gap-1.5">⚠️ Import Row Notes ({{ count(session('import_errors')) }} items):</div>
            <ul class="list-disc list-inside space-y-0.5 text-[11px] max-h-40 overflow-y-auto font-mono">
                @foreach(session('import_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- 📊 DUAL PANE WORKSPACE GRID MATRIX PANEL -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
        
        <!-- 📝 LEFT COLUMN: QUICK MEMBER ONBOARDING FORM (1/3 space) -->
                <!-- 📝 LEFT COLUMN: QUICK MEMBER ONBOARDING + BULK IMPORT (1/3 space) -->
        <div class="lg:col-span-1 space-y-6">

            <!-- CARD 1: SINGLE MEMBER ONBOARDING -->
            <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b">
                    <h3 class="font-bold text-gray-800 text-xs uppercase tracking-wider">Onboard New Profile</h3>
                </div>

                <form method="POST" action="{{ route('borrowers.store') }}" class="p-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">First Name *</label>
                        <input type="text" name="firstname" required placeholder="e.g. John" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Last Name *</label>
                        <input type="text" name="lastname" required placeholder="e.g. Omondi" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Phone Number (M-Pesa Mobile) *</label>
                        <input type="text" name="contact_no" required placeholder="e.g. 0712345678" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Email Address *</label>
                        <input type="email" name="email" required placeholder="e.g. name@domain.com" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">National ID Number / PIN *</label>
                        <input type="text" name="tax_id" required placeholder="e.g. 12345678" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Enrollment Date *</label>
                        <input type="date" name="registration_date" value="{{ date('Y-m-d') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-semibold text-gray-700" required>
                    </div>
                    
                    <div class="border-t pt-4 flex justify-end">
                        <button type="submit" :disabled="submitting" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow transition">
                            <span x-text="submitting ? 'Registering...' : '👤 Onboard Member Profile'"></span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- CARD 2: BULK CSV MEMBER ONBOARDING WITH INTERACTIVE TOOLTIP -->
            <div class="bg-white rounded-xl shadow border border-gray-100 overflow-visible" x-data="{ showCsvGuide: false }">
                <div class="p-4 bg-slate-900 text-white rounded-t-xl flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="font-bold text-xs uppercase tracking-wider">Bulk CSV Member Import</h3>
                                <!-- Interactive Info Tooltip Trigger -->
                                <div class="relative inline-block" @mouseenter="showCsvGuide = true" @mouseleave="showCsvGuide = false">
                                    <button type="button" @click="showCsvGuide = !showCsvGuide"
                                            aria-label="CSV Column Guide"
                                            class="w-4 h-4 rounded-full bg-blue-500/30 hover:bg-blue-500 text-blue-200 hover:text-white border border-blue-400/40 text-[10px] font-black flex items-center justify-center transition">
                                        ?
                                    </button>

                                    <!-- Tooltip Popover -->
                                    <div x-show="showCsvGuide" x-cloak x-transition
                                         class="absolute left-0 top-6 z-50 w-72 sm:w-80 bg-slate-800 text-white border border-slate-700 rounded-xl shadow-xl p-3.5 text-[11px] leading-relaxed space-y-2">
                                        <div class="flex items-center justify-between border-b border-slate-700 pb-1.5">
                                            <span class="font-bold text-blue-300 uppercase tracking-wider text-[10px]">Required & Optional CSV Columns</span>
                                            <button type="button" @click="showCsvGuide = false" class="text-slate-400 hover:text-white font-bold">&times;</button>
                                        </div>
                                        <div>
                                            <span class="text-emerald-400 font-bold block text-[10px] uppercase">Required Headers:</span>
                                            <p class="font-mono text-[10px] text-slate-200 mt-0.5">firstname, lastname, contact_no</p>
                                        </div>
                                        <div>
                                            <span class="text-amber-300 font-bold block text-[10px] uppercase">Optional Headers:</span>
                                            <p class="font-mono text-[10px] text-slate-300 mt-0.5">middlename, email, tax_id, registration_date (YYYY-MM-DD), address, borrower_status</p>
                                        </div>
                                        <div class="bg-slate-900/80 p-2 rounded-lg text-[10px] text-slate-300 border border-slate-700/60">
                                            💡 <strong>Auto-Checks:</strong> Kenyan phone numbers (<code class="text-blue-300">712...</code> / <code class="text-blue-300">+254...</code>) normalize to <code class="text-blue-300">07...</code>, and existing phone/ID numbers are skipped automatically.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <p class="text-[10px] text-slate-300 mt-0.5">Onboard historical members from Excel/CSV in one batch.</p>
                        </div>
                    </div>
                    <a href="{{ route('borrowers.import.template') }}"
                       class="bg-white/10 hover:bg-white/20 text-white font-bold text-[10px] px-2.5 py-1.5 rounded-lg border border-white/20 transition whitespace-nowrap">
                        📄 Sample CSV
                    </a>
                </div>

                <form method="POST" action="{{ route('borrowers.import') }}" enctype="multipart/form-data" class="p-5 space-y-3" x-data="{ uploading: false }" @submit="uploading = true">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Select CSV File (.csv) *</label>
                        <input type="file" name="csv_file" accept=".csv,text/csv" required
                               class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-gray-50 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-[10px] text-gray-400 mt-1">In Excel, choose <strong>File → Save As → CSV (Comma delimited)</strong>.</p>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="submit" :disabled="uploading"
                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow transition">
                            <span x-text="uploading ? 'Importing Members...' : '📤 Upload & Import Members'"></span>
                        </button>
                    </div>
                </form>
            </div>

        </div>


        <!-- 🗂️ RIGHT COLUMN: ACTIVE MEMBERS ROLL DIRECTORY (2/3 space) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50 border-b flex flex-col sm:flex-row justify-between items-center gap-2">
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Active Members Directory Roster</h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">Chronologically ordered from your first join date going down.</p>
                </div>
                <!-- 🚀 STRATEGIC MANAGEMENT DESK REDIRECT LINK -->
                <a href="{{ route('borrowers.master_register') }}" class="bg-slate-800 hover:bg-black text-white font-bold text-xs px-4 py-2 rounded-xl shadow transition">
                    ⚙️ Open Advanced Management Desk →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Chama Profile Name</th>
                            <th class="px-4 py-3 text-left">National ID</th>
                            <th class="px-4 py-3 text-left">Contact Mobile</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Date Enlisted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($borrowers as $member)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-4 py-3.5 font-bold">
                                    <!-- 🚀 LINK CONTEXT PASS-THROUGH: Passes their name straight into the search filter bar on click -->
                                    <a href="{{ route('borrowers.master_register', ['search' => $member->firstname]) }}" class="text-blue-600 hover:underline flex items-center gap-1.5">
                                        👤 {{ $member->firstname }} {{ $member->lastname }}
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 font-mono text-gray-500 font-semibold">{{ $member->tax_id ?? 'N/A' }}</td>
                                <td class="px-4 py-3.5 font-mono text-gray-600"> {{ $member->contact_no }}</td>

                                <td class="px-4 py-3.5 text-center">
                @if($member['borrower_status'] === 'active')
                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono border shadow-3xs bg-green-50 text-green-700 border-green-200">
                        active
                    </span>
                @else
                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono border shadow-3xs bg-red-50 text-red-700 border-red-200">
                        inactive
                    </span>
                @endif
            </td>

                                <td class="px-4 py-3.5 text-right text-slate-500 font-semibold">
                                    {{ $member->registration_date ? \Carbon\Carbon::parse($member->registration_date)->format('d M Y') : $member->created_at->format('d M Y') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-400 italic">No registered member files found inside the registry database directory.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($borrowers->hasPages())
                <div class="p-3 border-t bg-gray-50/50 flex justify-end">
                    {{ $borrowers->links() }}
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
