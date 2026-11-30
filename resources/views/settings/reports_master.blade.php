@extends('layouts.erp')

@section('title', 'Reports Configuration Master')

@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Reports Configuration Master</h2>
            <p class="text-xs text-gray-500 mt-0.5">Customize statement header titles, default accounting currencies, and calendar target dates.</p>
        </div>
        <a href="{{ route('settings.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Settings Hub
        </a>
    </div>

    {{-- SUCCESS RESPONSE BANNER --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    {{-- SYSTEM CONFIGURATION INTERACTIVE FORM CARD --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 p-6 max-w-2xl">
        <form action="{{ route('settings.reports_master.update') }}" method="POST" class="space-y-5 text-xs font-semibold text-gray-600">
            @csrf

            <!-- INPUT 1: DOCUMENT LETTERHEAD BRANDING TITLE -->
            <div>
                <label class="block mb-1.5 text-gray-700">Statement Document Header Title Text *</label>
                <input type="text" name="statement_branding_title" 
                       value="{{ $configs['statement_branding_title'] ?? 'CHAMA GENERAL FINANCIAL STATEMENT' }}" 
                       required class="w-full border rounded-lg p-2.5 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                <p class="text-[10px] text-gray-400 font-normal mt-1">This prints cleanly right at the top layout of all downloaded member statement PDF files.</p>
            </div>

            <!-- TWO COLUMN INPUT SPLIT GRID -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                
                <!-- INPUT 2: ACCOUNTING CURRENCY -->
                <div>
                    <label class="block mb-1.5 text-gray-700">Reporting Currency Base Symbol *</label>
                    <input type="text" name="reporting_currency" 
                           value="{{ $configs['reporting_currency'] ?? 'KES' }}" 
                           required class="w-full border rounded-lg p-2.5 font-mono font-bold text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>

                <!-- INPUT 3: FISCAL YEAR START -->
                <div>
                    <label class="block mb-1.5 text-gray-700">Chama Financial Year Start Month *</label>
                    <input type="month" name="financial_year_start" 
                           value="{{ $configs['financial_year_start'] ?? date('Y-01') }}" 
                           required class="w-full border rounded-lg p-2.5 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>

            </div>

            <!-- INPUT 4: ANALYTICS THEME CHIPS -->
            <div>
                <label class="block mb-1.5 text-gray-700">Analytics Trend Charts Color Accent Theme *</label>
                <select name="chart_theme_accent" required class="w-full border border-gray-300 rounded-lg p-2.5 font-semibold bg-gray-50 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                    <option value="#2563eb" {{ ($configs['chart_theme_accent'] ?? '') === '#2563eb' ? 'selected' : '' }}>🔵 Corporate Cobalt Blue Theme</option>
                    <option value="#059669" {{ ($configs['chart_theme_accent'] ?? '') === '#059669' ? 'selected' : '' }}>🟢 Forest Emerald Green Theme</option>
                    <option value="#4f46e5" {{ ($configs['chart_theme_accent'] ?? '') === '#4f46e5' ? 'selected' : '' }}>🟣 Indigo Premium Classic Theme</option>
                    <option value="#dc2626" {{ ($configs['chart_theme_accent'] ?? '') === '#dc2626' ? 'selected' : '' }}>🔴 Crimson Red Warning Theme</option>
                </select>
                <p class="text-[10px] text-gray-400 font-normal mt-1">Changes the live color fill accent of the background lines on your contributions analytics trend graphs.</p>
            </div>

            

            <!-- SUBMIT BUTTON DESK ACTION FOOTER -->
            <div class="pt-4 border-t border-gray-100 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition">
                    Save Reports Master Configurations
                </button>
            </div>

        </form>
    </div>

</div>
@endsection

