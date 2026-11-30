@extends('layouts.erp')

@section('title', 'Edit Loan')

@section('content')

<div class="max-w-3xl mx-auto py-8">

    <h2 class="text-2xl font-bold mb-6">
        Edit Loan
    </h2>

    <form method="POST"
          action="{{ route('loans.update', $loan->id) }}"
          class="bg-white p-6 rounded shadow space-y-4">

        @csrf
        @method('PUT')

        <!-- <div>
            <label class="block mb-1">Borrower</label>

            <!-- <select name="borrower_id"
                    class="w-full border rounded p-2">

                @foreach($borrowers as $b)
                    <option value="{{ $b->id }}"
                        {{ $loan->borrower_id == $b->id ? 'selected' : '' }}>

                        {{ $b->firstname }} {{ $b->lastname }}

                    </option>
                @endforeach

            </select> 
        </div>-->

        <div>
            <label class="text-sm font-medium">
                Borrower
            </label>

            <input
                type="text"
                value="{{ $loan->borrower->full_name }}"
                class="w-full border rounded p-2 bg-gray-100"
                readonly
            >
        </div>

        <div>

            <label class="block text-sm font-medium mb-1">
                Requested Amount
            </label>

            <input
                type="number"
                value="{{ $loan->requested_amount }}"
                class="w-full border rounded p-2 bg-gray-100"
                readonly
            >

        </div>

        <div>

            <label class="block text-sm font-medium mb-1">
                Approved Amount
            </label>

            <input
                type="number"
                name="approved_amount"
                value="{{ old('approved_amount', $loan->approved_amount) }}"
                class="w-full border rounded p-2"
            >

        </div>

        <!--<div>
            <label class="block mb-1">Amount</label>

            <input type="number"
                   name="amount"
                   value="{{ $loan->amount }}"
                   class="w-full border rounded p-2">
        </div>-->

        <div>
            <label class="block mb-1">Interest Rate</label>

            <input type="number"
                   step="0.01"
                   name="interest_rate"
                   value="{{ $loan->interest_rate }}"
                   class="w-full border rounded p-2 bg-gray-100"
                   readonly 
            >
        </div>

        <div>

            <label>Duration (Months)</label>

            <input
                type="number"
                name="duration_months"
                value="{{ old('duration_months', $loan->duration_months) }}"
                class="w-full border rounded p-2"
            >

        </div>

        <div>
            <label>Loan Status</label>

            <input
                type="text"
                value="{{ strtoupper($loan->loan_status) }}"
                readonly
                class="w-full border rounded p-2 bg-gray-100 bg-gray-100"
            >
        </div>

        <!--<div>
            <label>Application Status</label>

            <select
                name="application_status"
                class="w-full border rounded p-2"
            >
                <option value="pending" {{ $loan->application_status == 'pending' ? 'selected' : '' }}>
                    Pending
                </option>

                <option value="active" {{ $loan->application_status == 'active' ? 'selected' : '' }}>
                    Active
                </option>

                <option value="paid" {{ $loan->application_status == 'paid' ? 'selected' : '' }}>
                    Paid
                </option>

                <option value="overdue" {{ $loan->application_status == 'overdue' ? 'selected' : '' }}>
                    Overdue
                </option>

            </select>
        </div>-->

        <!--<div>
            <label>Application Status</label>

            <select
                name="application_status"
                class="w-full border rounded p-2"
            >
                <option value="pending"
                    {{ $loan->application_status == 'pending' ? 'selected' : '' }}>
                        Pending
                </option>

                <option value="approved"
                    {{ $loan->application_status == 'approved' ? 'selected' : '' }}>
                        Approved
                </option>

                <option value="rejected"
                    {{ $loan->application_status == 'rejected' ? 'selected' : '' }}>
                        Rejected
                </option>
            </select>   
        </div>-->

        <div>
            <label>Application Status</label>

            <input
                type="text"
                value="{{ strtoupper($loan->application_status) }}"
                readonly
                class="w-full border rounded p-2 bg-gray-100 bg-gray-100"
            >
        </div>

        <button class="bg-blue-600 text-white px-4 py-2 rounded">
            Update Loan
        </button>

    </form>

</div>

</div>

@endsection
