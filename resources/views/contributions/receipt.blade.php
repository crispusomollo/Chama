@extends('layouts.erp')

@section('title', 'Contribution Receipt')

@section('content')

<div class="max-w-3xl mx-auto bg-white shadow rounded-xl p-8">

    <div class="flex justify-between items-start border-b pb-4">

        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Contribution Receipt
            </h1>

            <p class="text-sm text-gray-500">
                Official Contribution Acknowledgement
            </p>
        </div>

        <div class="text-right">
            <p class="text-sm text-gray-500">
                Receipt No
            </p>

            <h2 class="font-bold text-indigo-600">
                {{ $contribution->receipt_no }}
            </h2>
        </div>

    </div>

    <div class="grid grid-cols-2 gap-6 mt-6">

        <div>
            <p class="text-sm text-gray-500">
                Member
            </p>
            <h2 class="font-semibold text-gray-800">
                {{ $contribution->borrower->full_name }}
            </h2>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Contribution Date
            </p>
            <h2 class="font-semibold text-gray-800">
                {{ $contribution->contribution_date }}
            </h2>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Total Amount
            </p>
            <h2 class="font-bold text-green-600 text-xl">
                KES {{ number_format($contribution->amount, 2) }}
            </h2>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Contribution Type
            </p>
            <h2 class="font-semibold text-gray-800 uppercase tracking-wide">
                {{ $contribution->type }}
            </h2>
        </div>

    </div>

    {{-- DYNAMIC BREAKDOWN REGISTER --}}
    <div class="mt-8 border rounded-xl overflow-hidden">

        <div class="bg-gray-100 px-4 py-3 font-semibold text-gray-700">
            Contribution Breakdown
        </div>

        <table class="w-full text-sm">

            <tr class="border-b">
                <td class="p-3 text-gray-600">Shares Contribution</td>
                {{-- 🔥 FIXED: Changed from hardcoded 1000 to dynamic model value --}}
                <td class="p-3 text-right font-bold text-green-700">
                    KES {{ number_format($contribution->shares_amount ?? 0, 2) }}
                </td>
            </tr>

            <tr class="border-b">
                <td class="p-3 text-gray-600">Insurance Contribution</td>
                {{-- 🔥 FIXED: Changed from hardcoded 300 to dynamic model value --}}
                <td class="p-3 text-right font-bold text-blue-700">
                    KES {{ number_format($contribution->insurance_amount ?? 0, 2) }}
                </td>
            </tr>

            {{-- 🔥 NEW DYNAMIC WELFARE OPTION INCLUSION --}}
            @if(($contribution->welfare_amount ?? 0) > 0 || $contribution->type === 'welfare')
            <tr class="border-b bg-amber-50/20">
                <td class="p-3 text-gray-600">Welfare Pool Deposit</td>
                <td class="p-3 text-right font-bold text-amber-700">
                    KES {{ number_format($contribution->welfare_amount ?? ($contribution->type === 'welfare' ? $contribution->amount : 0), 2) }}
                </td>
            </tr>
            @endif

        </table>

    </div>

    <div class="mt-8 flex justify-end gap-3 print:hidden">

        <button
            onclick="window.print()"
            class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-5 py-2 rounded-lg shadow-sm transition">
            Print Receipt
        </button>

        <a href="{{ route('contributions.index') }}"
           class="bg-gray-800 hover:bg-gray-900 text-white font-medium px-5 py-2 rounded-lg shadow-sm transition">
            Back
        </a>

    </div>

</div>

@endsection

