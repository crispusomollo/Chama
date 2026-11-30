@extends('layouts.erp')

@section('title', 'Welfare Disbursement Voucher')

@section('content')

<div class="max-w-3xl mx-auto bg-white shadow rounded-xl p-8">

    <!-- HEADER BLOCK ROW -->
    <div class="flex justify-between items-start border-b pb-4">

        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Welfare Disbursement Voucher
            </h1>

            <p class="text-sm text-gray-500">
                Official Financial Welfare Payout Acknowledgement
            </p>
        </div>

        <div class="text-right">
            <p class="text-sm text-gray-500">
                Voucher Reference No
            </p>

            <h2 class="font-bold text-red-600">
                #CHM-WEL-{{ str_pad($claim->id, 5, '0', STR_PAD_LEFT) }}
            </h2>
        </div>

    </div>

    <!-- METRICS CARD DISPLAY GRID -->
    <div class="grid grid-cols-2 gap-6 mt-6">

        <div>
            <p class="text-sm text-gray-500">
                Beneficiary Member
            </p>

            <h2 class="font-semibold text-gray-800">
                {{ $claim->member->firstname ?? 'Unknown' }} {{ $claim->member->lastname ?? 'Member' }}
            </h2>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Disbursement Date
            </p>

            <h2 class="font-semibold text-gray-800">
                {{ $claim->reviewed_at ? \Carbon\Carbon::parse($claim->reviewed_at)->format('Y-m-d H:i') : $claim->created_at->format('Y-m-d H:i') }}
            </h2>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Total Funds Released
            </p>

            <h2 class="font-bold text-red-600 text-xl">
                KES {{ number_format($claim->amount_approved, 2) }}
            </h2>
        </div>

        <div>
            <p class="text-sm text-gray-500">
                Welfare Relief Category
            </p>

            <h2 class="font-semibold text-gray-800 uppercase tracking-wide">
                {{ str_replace('_', ' ', $claim->claim_type) }}
            </h2>
        </div>

    </div>

    {{-- DYNAMIC FUND AUDIT BREAKDOWN SECTION --}}
    <div class="mt-8 border rounded-xl overflow-hidden">

        <div class="bg-gray-50 px-4 py-3 font-semibold border-b text-gray-700">
            Disbursement Breakdown Ledger Details
        </div>

        <table class="w-full text-sm">
            <tr class="border-b">
                <td class="p-3 text-gray-600">Initial Allocation Requested</td>
                <td class="p-3 text-right font-medium text-gray-800">
                    KES {{ number_format($claim->amount_requested, 2) }}
                </td>
            </tr>

            <tr class="border-b bg-gray-50/30">
                <td class="p-3 text-gray-600">Claim Summary Context Notes</td>
                <td class="p-3 text-right text-gray-500 italic max-w-xs truncate">
                    "{{ $claim->description }}"
                </td>
            </tr>

            <tr>
                <td class="p-3 font-bold text-gray-900">Approved Payout Value Charged (Debit)</td>
                <td class="p-3 text-right font-black text-red-600">
                    KES {{ number_format($claim->amount_approved, 2) }}
                </td>
            </tr>
        </table>

    </div>

    <!-- CONTROL FOOTER SUBMISSION BUTTONS ROW -->
    <div class="mt-8 flex justify-end gap-3 print:hidden">

        <button
            onclick="window.print()"
            class="bg-red-600 hover:bg-red-700 text-white font-medium px-5 py-2 rounded-lg shadow-sm transition">
            Print Voucher
        </button>

        <a href="{{ route('welfare.index') }}"
           class="bg-gray-800 hover:bg-gray-900 text-white font-medium px-5 py-2 rounded-lg shadow-sm transition">
            Back
        </a>

    </div>

</div>

@endsection

