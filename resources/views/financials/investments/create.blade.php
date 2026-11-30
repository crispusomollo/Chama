@extends('layouts.erp')

@section('title', 'Deploy Capital Asset Venture')

@section('content')
<div class="space-y-6 max-w-3xl mx-auto">

    {{-- 1. HEADER BANNER RIBBON --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Deploy New Capital Investment Venture
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Onboard a new shared group asset profile. Deployed funds will be drawn directly out of the main vault liquidity pool ledger.
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ route('investments.index') }}" class="inline-flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3.5 py-2 rounded-xl transition">
                ⬅️ Back to Portfolio
            </a>
        </div>
    </div>

    {{-- 2. DYNAMIC VAULT LIQUIDITY PROTECTION CARD --}}
    <div class="bg-slate-900 text-white p-5 rounded-xl shadow-md border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Available Central Vault Liquidity Till</span>
            <h3 class="text-2xl font-mono font-black text-blue-400 mt-1">
                {{ $currency }} {{ number_format($currentVaultLiquidity, 2) }}
            </h3>
            <p class="text-[11px] text-slate-400 mt-0.5 leading-normal">
                Core Guardrail Matrix Bounds: Capital procurement layout valuations can never exceed this physical cash base on disk.
            </p>
        </div>
        <div class="text-3xl p-3 bg-slate-800/60 rounded-xl border border-slate-800 hidden sm:block">
            🛡️
        </div>
    </div>

    {{-- 3. VALIDATION AND INTAKE INPUT CONTAINER SHEET --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <form action="{{ route('investments.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5 font-sans">
            @csrf

            {{-- ERROR RESPONSE FLASH BANNER --}}
            @if($errors->any() || session('error'))
                <div class="p-4 bg-red-50 border border-red-200 text-xs font-semibold text-red-800 rounded-xl space-y-1">
                    @if(session('error'))
                        <p>⚠️ {{ session('error') }}</p>
                    @endif
                    @foreach($errors->all() as $error)
                        <p>• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                
                {{-- Asset Name Field --}}
                <div class="space-y-1">
                    <label for="asset_name" class="block text-xs font-bold text-gray-700 uppercase tracking-wide">Asset Name / Particulars</label>
                    <input type="text" name="asset_name" id="asset_name" value="{{ old('asset_name') }}" placeholder="e.g. Juja Plot 4B, Cytonn MMF Core Pool" class="w-full text-xs font-medium border border-gray-200 rounded-lg p-2.5 bg-gray-50/30 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none" required>
                </div>

                {{-- Category Stream Selection Dropdown --}}
                <div class="space-y-1">
                    <label for="category" class="block text-xs font-bold text-gray-700 uppercase tracking-wide">Investment Sector Category</label>
                    <select name="category" id="category" class="w-full text-xs font-bold border border-gray-200 rounded-lg p-2.5 bg-gray-50/30 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none" required>
                        <option value="" disabled selected>-- Select Sector Allocation --</option>
                        <option value="Land" {{ old('category') === 'Land' ? 'selected' : '' }}>Land / Plots</option>
                        <option value="Property" {{ old('category') === 'Property' ? 'selected' : '' }}>Real Estate Property</option>
                        <option value="Money Market Fund" {{ old('category') === 'Money Market Fund' ? 'selected' : '' }}>Money Market Fund (MMF)</option>
                        <option value="Treasury Bills" {{ old('category') === 'Treasury Bills' ? 'selected' : '' }}>Government Treasury Bills / Bonds</option>
                        <option value="Business Venture" {{ old('category') === 'Business Venture' ? 'selected' : '' }}>Shared Business Project</option>
                        <option value="Other" {{ old('category') === 'Other' ? 'selected' : '' }}>Other Asset Class Portfolio</option>
                    </select>
                </div>

                {{-- Capital Price Procurement Cost Amount --}}
                <div class="space-y-1">
                    <label for="purchase_price" class="block text-xs font-bold text-gray-700 uppercase tracking-wide">Purchase Price Cost ({{ $currency }})</label>
                    <input type="number" step="0.01" min="1" max="{{ $currentVaultLiquidity }}" name="purchase_price" id="purchase_price" value="{{ old('purchase_price') }}" placeholder="0.00" class="w-full text-xs font-bold font-mono border border-gray-200 rounded-lg p-2.5 bg-gray-50/30 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none" required>
                </div>

                {{-- Purchase Procurement Date Reference Calendar --}}
                <div class="space-y-1">
                    <label for="purchase_date" class="block text-xs font-bold text-gray-700 uppercase tracking-wide">Acquisition Date Reference</label>
                    <input type="date" max="{{ date('Y-m-d') }}" name="purchase_date" id="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" class="w-full text-xs font-bold border border-gray-200 rounded-lg p-2.5 bg-gray-50/30 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none" required>
                </div>

            </div>

            {{-- Explanatory Board Minutes Narrative Memo Description --}}
            <div class="space-y-1">
                <label for="description" class="block text-xs font-bold text-gray-700 uppercase tracking-wide">Resolution Rationale / Description Details Memo</label>
                <textarea name="description" id="description" rows="4" placeholder="Detail the committee rationale, background resolution data particulars, or contract payout configurations..." class="w-full text-xs font-medium border border-gray-200 rounded-lg p-2.5 bg-gray-50/30 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none resize-none leading-relaxed" required>{{ old('description') }}</textarea>
            </div>

            {{-- Attachment Path Upload Drag Input field --}}
            <div class="space-y-1">
                <label for="attachment" class="block text-xs font-bold text-gray-700 uppercase tracking-wide">Upload Legal Deed Certificate / Partnership Agreement Document Slips</label>
                <div class="border border-dashed border-gray-300 rounded-lg p-3 bg-gray-50/40 flex items-center gap-3 hover:bg-gray-50 transition relative">
                    <span class="text-xl">📂</span>
                    <div class="text-left">
                        <input type="file" name="attachment" id="attachment" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <p class="text-[11px] font-bold text-gray-700">Choose file or drag attachment slip scan photos here...</p>
                        <p class="text-[9px] text-gray-400 font-medium">Supports PDF, JPG, PNG vectors streams (Max bounds size allocation: 10MB)</p>
                    </div>
                </div>
            </div>

            {{-- Form Submit Execution Action Row --}}
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('investments.index') }}" class="bg-gray-50 border text-gray-600 font-bold text-[11px] px-5 py-2.5 rounded-xl transition hover:bg-gray-100">
                    Cancel Out
                </a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] px-6 py-2.5 rounded-xl shadow-sm transition uppercase tracking-wider">
                    Authorize and Release Capital Funds 🚀
                </button>
            </div>

        </form>
    </div>

</div>
@endsection

