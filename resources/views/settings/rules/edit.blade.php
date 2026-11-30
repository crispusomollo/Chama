@extends('layouts.erp')

@section('title', 'Adjust System Policy')

@section('content')
<div class="space-y-6">

    {{-- HEADER ROW --}}
    <div class="flex justify-between items-center bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-base font-bold text-gray-800">Adjust System Rule Threshold</h2>
            <p class="text-xs text-gray-500 mt-0.5">Modifying: <span class="font-bold text-indigo-600 font-mono">{{ strtoupper(str_replace('_', ' ', $rule->key)) }}</span></p>
        </div>
        <a href="{{ route('rules.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2 rounded-lg border transition">
            Cancel
        </a>
    </div>

    {{-- INTERACTIVE POLICY ENTRY CARD FORM --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 p-6 max-w-md">
        <form action="{{ route('rules.update', $rule->id) }}" method="POST" class="space-y-4 text-xs font-semibold text-gray-600">
            @csrf
            @method('PUT')

            <div>
                <label class="block mb-1.5 text-gray-700">Configure Rule Value *</label>
                <input type="text" name="value" value="{{ $rule->value }}" required 
                       class="w-full border border-gray-300 rounded-lg p-2.5 font-mono font-bold text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                <p class="text-[10px] text-gray-400 font-normal mt-1">Changes are applied immediately across all active member borrowing calculators.</p>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm transition">
                    Update Policy Value & Log Audit
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

