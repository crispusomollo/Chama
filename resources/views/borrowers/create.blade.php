@extends('layouts.erp')

@section('title', 'Register New Chama Member')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER NAVIGATION ROW -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-xs border border-gray-100 print:hidden">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Register New Member</h2>
            <p class="text-xs text-gray-500 mt-0.5">Capture personal details to onboard a new profile into the Chama registry book.</p>
        </div>
        <a href="{{ route('borrowers.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Registry
        </a>
    </div>

    <!-- MAIN ACTIVE SPLIT GRID WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- 📝 LEFT COLUMN: REGISTRATION DATA FORM (Takes up 2/3 space) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-700 text-xs uppercase tracking-wider">Onboarding Profile Credentials</h3>
            </div>

            <form method="POST" action="{{ route('borrowers.store') }}" class="p-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf

                <!-- NAME FIELDS ROW -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">First Name *</label>
                        <input type="text" name="firstname" required value="{{ old('firstname') }}" placeholder="e.g. John" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Middle Name (Optional)</label>
                        <input type="text" name="middlename" value="{{ old('middlename') }}" placeholder="e.g. Kiprop" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Last Name *</label>
                        <input type="text" name="lastname" required value="{{ old('lastname') }}" placeholder="e.g. Omondi" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                </div>

                <!-- CONTACT CHANNELS FIELDS ROW -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Phone Number (Safaricom M-Pesa Format) *</label>
                        <input type="text" name="contact_no" required value="{{ old('contact_no') }}" placeholder="e.g. 0712345678" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Email Address *</label>
                        <input type="email" name="email" required value="{{ old('email') }}" placeholder="e.g. member@chama.com" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                </div>

                <!-- IDENTIFICATION DATA FIELDS ROW -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">National ID Number *</label>
                        <input type="text" name="tax_id" required value="{{ old('tax_id') }}" placeholder="e.g. 12345678" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Official Registration Date *</label>
                        <input type="date" name="registration_date" value="{{ old('registration_date', date('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500" required>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Residential Address (Optional)</label>
                    <textarea name="address" rows="2" placeholder="Describe member residence place location details..." class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-blue-500"></textarea>
                </div>

                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" :disabled="submitting" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow-xs transition">
                        <span x-text="submitting ? 'Registering...' : '👤 Confirm New Registration'"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 📑 RIGHT COLUMN: REGULATION FRAMEWORK HELPER BOX (Takes up 1/3 space) -->
        <div class="lg:col-span-1 bg-white p-5 rounded-xl shadow-xs border border-gray-100 space-y-4">
            <h4 class="font-bold text-gray-800 text-xs border-b pb-2 uppercase tracking-wide text-blue-600">Onboarding Rules</h4>
            
            <div class="space-y-3 text-xs leading-relaxed text-gray-600">
                <div class="flex items-start gap-2.5">
                    <span class="text-blue-500 font-bold">📌</span>
                    <p><strong>Unique Phone Validation:</strong> Ensure mobile formats are typed accurately. Duplicate phone lines or National ID entries are rejected automatically by the database.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="text-blue-500 font-bold">⏳</span>
                    <p><strong>Timeline Initialization:</strong> The chosen <em>Registration Date</em> acts as the structural point for our background accounting engine loop. Future monthly contribution schedules generate forward from this month.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="text-blue-500 font-bold">📱</span>
                    <p><strong>M-Pesa Automation Ready:</strong> Double-check the phone line formatting. This cell serves as the endpoint pointer for the M-Pesa STK Push API automation module.</p>
                </div>
            </div>

            <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 text-[11px] text-blue-700 leading-normal">
                💡 <strong>Probation Rules:</strong> Once registered successfully, the system flags the member as active, but locks borrowing rights until a minimum of 3 consecutive monthly contributions are settled.
            </div>
        </div>

    </div>
</div>
@endsection

