@extends('layouts.erp')

@section('title', 'System Settings & Core Parameters Desk')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto mt-2 animate-fadeIn">

    <!-- FLASH MESSAGES HANDLING RIBBON -->
    @if(session('success'))
        <div class="p-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 rounded-xl shadow-3xs text-xs font-bold font-sans">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-red-100 border-l-4 border-red-500 text-red-800 rounded-xl shadow-3xs text-xs font-bold font-sans">
            🛑 {{ session('error') }}
        </div>
    @endif

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
        <!-- 🚀 FIXED: Removed the copy-paste typo tracking string -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Mfumo wa Mipangilio (System Settings Control Center)</h2>
            <p class="text-xs text-gray-500 mt-0.5">Configure global operational business variables, manage reporting currency units, and adjust fixed interest margins.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs font-sans shrink-0">
            ← Return to Financials Hub
        </a>
    </div>


    <!-- ⚙️ BULK PARAMETER SYSTEM MODIFICATION FORM INTERFACE -->
    <form method="POST" action="{{ route('financials.mipangilio.save') }}" class="space-y-6 font-sans">
        @csrf

        <!-- SECTION HUB 1: GENERAL SYSTEM IDENTITY CONFIGURATIONS -->
        <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-slate-900 text-white border-b flex items-center gap-2">
                <span class="text-base">🏢</span>
                <h3 class="font-black text-white text-xs uppercase tracking-wider">Group 1: General Group Identity & Currency Configurations</h3>
            </div>
            <div class="p-5 space-y-4 text-xs font-semibold text-gray-700">
                @foreach($generalSettings as $setting)
                    <div class="flex flex-col space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $setting->setting_display_label }}</label>
                        <input type="text" name="{{ $setting->setting_key }}" value="{{ $setting->setting_value }}" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                    </div>
                @endforeach
            </div>
        </div>

        <!-- SECTION HUB 2: SWAHILI CREDIT & INTEREST RULES MARGINS -->
        <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-slate-900 text-white border-b flex items-center gap-2">
                <span class="text-base">📈</span>
                <h3 class="font-black text-white text-xs uppercase tracking-wider">Group 2: Deni Core Operational Parameters</h3>
            </div>
            <div class="p-5 space-y-4 text-xs font-semibold text-gray-700">
                @foreach($creditSettings as $setting)
                    <div class="flex flex-col space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $setting->setting_display_label }}</label>
                        <input type="number" step="0.01" min="0" name="{{ $setting->setting_key }}" value="{{ $setting->setting_value }}" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                    </div>
                @endforeach
            </div>
        </div>

        <!-- SECTION HUB 3: SECURITY CONTROLS & ADMINISTRATIVE LEVIES -->
        <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="p-4 bg-slate-900 text-white border-b flex items-center gap-2">
                <span class="text-base">🛡️</span>
                <h3 class="font-black text-white text-xs uppercase tracking-wider">Group 3: Profile Safety Enforcement Rules</h3>
            </div>
            <div class="p-5 space-y-4 text-xs font-semibold text-gray-700">
                @foreach($securitySettings as $setting)
                    <div class="flex flex-col space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $setting->setting_display_label }}</label>
                        <input type="number" step="0.01" min="0" name="{{ $setting->setting_key }}" value="{{ $setting->setting_value }}" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500 shadow-3xs text-gray-800">
                    </div>
                @endforeach
            </div>
        </div>

        <!-- TRANSACTION SUBMISSION FOOTER ACTION BUTTONS -->
        <div class="flex justify-end gap-2 pt-2 text-xs font-bold">
            <a href="{{ route('financials.index') }}" class="px-5 py-3 border border-gray-300 text-gray-500 rounded-xl hover:bg-gray-50 font-bold transition shadow-3xs">
                Discard Changes
            </a>
            <button type="submit" class="px-6 py-3 bg-slate-900 hover:bg-black text-white rounded-xl shadow-md uppercase tracking-wide transition font-black">
                ⚙️ Synchronize Variable Configurations
            </button>
        </div>
    </form>

</div>
@endsection

