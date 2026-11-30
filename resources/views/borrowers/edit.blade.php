@extends('layouts.erp')

@section('title', 'Modify Member Credentials')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER NAVIGATION ROW -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-xs border border-gray-100 print:hidden">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Edit Member Profile</h2>
            <p class="text-xs text-gray-500 mt-0.5">Update configuration parameters or correct data entries for <strong>{{ $borrower->full_name }}</strong>.</p>
        </div>
        <a href="{{ route('borrowers.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Registry
        </a>
    </div>

    <!-- MAIN ACTIVE SPLIT GRID WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- 📝 LEFT COLUMN: MODIFICATION DATA FORM (Takes up 2/3 space) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-700 text-xs uppercase tracking-wider">Update Account Details</h3>
            </div>

            <form method="POST" action="{{ route('borrowers.update', $borrower->id) }}" class="p-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @method('PUT')

                <!-- NAME FIELDS ROW -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">First Name *</label>
                        <input type="text" name="firstname" required value="{{ old('firstname', $borrower->firstname) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Middle Name (Optional)</label>
                        <input type="text" name="middlename" value="{{ old('middlename', $borrower->middlename) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Last Name *</label>
                        <input type="text" name="lastname" required value="{{ old('lastname', $borrower->lastname) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                </div>

                <!-- CONTACT CHANNELS FIELDS ROW -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Phone Number *</label>
                        <input type="text" name="contact_no" required value="{{ old('contact_no', $borrower->contact_no) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Email Address *</label>
                        <input type="email" name="email" required value="{{ old('email', $borrower->email) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                </div>

                <!-- IDENTIFICATION DATA FIELDS ROW -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">National ID Number / PIN *</label>
                        
                        <input 
                            type="text" 
                            name="tax_id" 
                            required 
                            value="{{ old('tax_id', $borrower->tax_id) }}" 
                            placeholder="e.g. 12345678"
                            class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 font-mono font-bold text-gray-800 bg-white shadow-3xs"
                        >
                        <p class="text-[10px] text-gray-400 leading-normal mt-0.5">Ensure the ID card values are typed accurately to maintain matching audit logs properties.</p>
                    </div>

                    <!-- 🚀 ADDED: MEMBER STATUS OVERRIDE CONTROL MODIFIER -->
                    <div class="col-span-1">
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Administrative Membership Status *</label>
                        <select name="borrower_status" required class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 bg-gray-50 font-bold text-gray-700">
                            <option value="active" {{ $borrower->borrower_status === 'active' ? 'selected' : '' }}>🟢 Active Membership Roll</option>
                            <option value="inactive" {{ $borrower->borrower_status === 'inactive' ? 'selected' : '' }}>🔴 Inactive / Frozen Account Profile</option>
                        </select>
                    </div>


                                        
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Official Registration Date</label>
                        
                        <!-- 1. The visible read-only preview box (safe for accountants) -->
                        <input type="date" value="{{ \Carbon\Carbon::parse($borrower->registration_date ?? $borrower->created_at)->format('Y-m-d') }}" class="w-full border border-gray-200 rounded-lg p-2 text-xs bg-gray-50 text-gray-400 select-none shadow-3xs" readonly>
                        
                        <!-- 2. 🚀 THE FIX: This hidden input maps and passes the date back to your update method -->
                        <input type="hidden" name="registration_date" value="{{ \Carbon\Carbon::parse($borrower->registration_date ?? $borrower->created_at)->format('Y-m-d') }}">
                        
                        <p class="text-[10px] text-gray-400 leading-normal mt-0.5">Registration timelines are locked to protect historical accounting balance configurations.</p>
                    </div>

                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Residential Address (Optional)</label>
                    <textarea name="address" rows="2" class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-blue-500">{{ old('address', $borrower->address) }}</textarea>
                </div>

                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" :disabled="submitting" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow-xs transition">
                        <span x-text="submitting ? 'Updating...' : '⚙️ Save Profile Alterations'"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 📑 RIGHT COLUMN: AUDIT DATA LOCK HISTORY BOX (Takes up 1/3 space) -->
        <div class="lg:col-span-1 bg-white p-5 rounded-xl shadow-xs border border-gray-100 space-y-4">
            <h4 class="font-bold text-gray-800 text-xs border-b pb-2 uppercase tracking-wide text-orange-600">Compliance Audit</h4>
            
            <div class="space-y-3 text-xs leading-relaxed text-gray-600">
                <div class="flex items-start gap-2.5">
                    <span class="text-orange-500 font-bold">🔒</span>
                    <p><strong>Timeline Integrity:</strong> Notice that the <em>Registration Date</em> input box is completely locked and read-only. Altering active member start dates breaks past accounting schedules.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="text-blue-500 font-bold">📝</span>
                    <p><strong>Instant Syncing:</strong> Altering profile names, emails, or mobile values instantly re-maps matching parameter values across the Loans portfolio and Contributions receipts logs.</p>
                </div>
            </div>

            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 text-[11px] text-gray-500 leading-normal">
                👥 <strong>Profile Audit Tracker:</strong> Every update performed logs the timestamp along with the responsible officer ID row.
            </div>
        </div>

    </div>
</div>
@endsection

