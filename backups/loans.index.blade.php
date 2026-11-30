@extends('layouts.erp')

@section('title', 'Loans Management')

@section('content')

    {{-- UNIFORM ERP LOANS Lifecycles CONTROL CENTER HEADER BANNER --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Loan Portfolio Lifecycles Workspace
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Vet incoming application queues, manage delinquent collections, analyze default aging buckets, and audit recovery history.
            </p>
        </div>
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg">
            Active Portfolio Risk Index: SECURE
        </div>
    </div>


<div x-data="{ tab: 'applications', openCreate: false }" class="space-y-6">

    {{-- 🔥 1. THE REORGANIZED 5-BUTTON WORKSPACE MENU DESK --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        
        <button @click="openCreate = true" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs p-4 rounded-xl text-center shadow-sm flex flex-col items-center justify-center gap-2 transition">
            <span class="text-xl">📝</span> <span>New Loan Application</span>
        </button>
        
        <a href="{{ route('loans.list') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition">
            <span class="text-xl">🔍</span> <span>View Loans Register</span>
        </a>
        
        <a href="{{ route('loans.arrears') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition">
            <span class="text-xl">🚨</span> <span>Arrears Management</span>
        </a>
        
        <a href="{{ route('loans.repayments') }}" class="bg-gray-50 hover:bg-gray-100 text-gray-800 font-bold text-xs p-4 rounded-xl text-center border border-gray-200 flex flex-col items-center justify-center gap-2 transition">
            <span class="text-xl">💸</span> <span>Loan Repayments</span>
        </a>
        
        <a href="{{ route('borrowers.rankings') }}" class="bg-gradient-to-br from-indigo-50 to-blue-50 hover:from-indigo-100 hover:to-blue-100 text-blue-900 font-bold text-xs p-4 rounded-xl text-center border border-blue-200 flex flex-col items-center justify-center gap-2 transition">
            <span class="text-xl">📊</span> <span>Check Credit Scores</span>
        </a>

    </div>

    <!-- HEADER OVERVIEW TITLE -->
    <div class="flex justify-between items-center border-b border-gray-100 pb-2">
        <h2 class="text-xl font-bold text-gray-700">
            Chama Loan Registry Overview
        </h2>
    </div>

    <!-- 🔥 2. POLISHED KPI CARDS MATRIX GRID -->
    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-5 gap-4">

        <!-- Total Loans -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Loans</p>
            <h3 class="text-lg font-black text-gray-800 mt-1">
                {{ number_format($totalLoans) }}
            </h3>
        </div>

        <!-- Applications -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Applications</p>
            <h3 class="text-lg font-black text-yellow-600 mt-1">
                {{ number_format($pendingApplications) }}
            </h3>
        </div>

        <!-- Review Queue -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Review Queue</p>
            <h3 class="text-lg font-black text-indigo-600 mt-1">
                {{ number_format($reviewCount) }}
            </h3>
        </div>

        <!-- Active Loans -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Active Loans</p>
            <h3 class="text-lg font-black text-blue-600 mt-1">
                {{ number_format($activeLoansCount) }}
            </h3>
        </div>

        <!-- Performing -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Performing</p>
            <h3 class="text-lg font-black text-green-600 mt-1">
                {{ number_format($performingLoans) }}
            </h3>
        </div>

        <!-- Non Performing -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Non-Performing</p>
            <h3 class="text-lg font-black text-red-600 mt-1">
                {{ number_format($nonPerformingLoans) }}
            </h3>
        </div>

        <!-- Overdue -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Overdue Loans</p>
            <h3 class="text-lg font-black text-red-700 mt-1">
                {{ number_format($overdueLoansCount) }}
            </h3>
        </div>

        <!-- Disbursed -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Disbursed</p>
            <h3 class="text-base font-black text-purple-600 mt-1">
                KES {{ number_format($totalDisbursed, 2) }}
            </h3>
        </div>

        <!-- Portfolio -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Portfolio Principal</p>
            <h3 class="text-base font-black text-indigo-600 mt-1">
                KES {{ number_format($totalPortfolio, 2) }}
            </h3>
        </div>

        <!-- Outstanding -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Outstanding Balance</p>
            <h3 class="text-base font-black text-orange-600 mt-1">
                KES {{ number_format($totalOutstanding, 2) }}
            </h3>
        </div>

        <!-- Recovered -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Recovered</p>
            <h3 class="text-base font-black text-green-600 mt-1">
                KES {{ number_format($totalRecovered, 2) }}
            </h3>
        </div>

        <!-- Penalties -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Unpaid Penalties</p>
            <h3 class="text-base font-black text-red-500 mt-1">
                KES {{ number_format($totalPenalties, 2) }}
            </h3>
        </div>

        <!-- Portfolio Value -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Portfolio Value</p>
            <h3 class="text-base font-black text-cyan-600 mt-1">
                KES {{ number_format($portfolioValue, 2) }}
            </h3>
        </div>

        <!-- Collection Rate -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Collection Rate</p>
            <h3 class="text-lg font-black text-emerald-600 mt-1">
                {{ number_format($collectionRate, 1) }}%
            </h3>
        </div>

        <!-- Current -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Current Serving</p>
            <h3 class="text-lg font-black text-green-600 mt-1">
                {{ $currentLoans }}
            </h3>
        </div>

        <!-- 1-30 Days Late -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">1-30 Days Late</p>
            <h3 class="text-lg font-black text-yellow-600 mt-1">
                {{ $days30 }}
            </h3>
        </div>

        <!-- 31-60 Days Late -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">31-60 Days Late</p>
            <h3 class="text-lg font-black text-strong-orange mt-1 text-orange-600">
                {{ $days60 }}
            </h3>
        </div>

        <!-- 61-90 Days Late -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">61-90 Days Late</p>
            <h3 class="text-lg font-black text-red-500 mt-1">
                {{ $days90 }}
            </h3>
        </div>

        <!-- 90+ Days Late -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">90+ Days Late Default</p>
            <h3 class="text-lg font-black text-red-700 mt-1">
                {{ $days90plus }}
            </h3>
        </div>

    </div>

    




    {{-- QUICK GRIDS MATRIX 2: RISK EXPOSURE TRACKERS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        
        {{-- TOP BORROWERS RANKINGS --}}
        <div class="space-y-3">
            <div class="px-1">
                <h3 class="font-bold text-gray-800 text-sm">Top Borrowers</h3>
                <p class="text-xs text-gray-400">Highest cumulative approved loan totals since enrollment.</p>
            </div>
            
            <x-chama-table :headers="['Chama Member Name', 'Approved Capital Allotment']">
                @foreach($topBorrowers as $borrower)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="p-3.5 font-bold text-gray-800 text-xs">
                            {{ $borrower->full_name }}
                        </td>
                        <td class="p-3.5 text-right font-black text-slate-700 text-xs">
                            KES {{ number_format($borrower->loans_sum_approved_amount ?? 0, 2) }}
                        </td>
                    </tr>
                @endforeach
            </x-chama-table>
        </div>

        {{-- LARGEST OUTSTANDING LOAN LIABILITIES --}}
        <div class="space-y-3">
            <div class="px-1">
                <h3 class="font-bold text-red-700 text-sm">Largest Outstanding Loans</h3>
                <p class="text-xs text-gray-400">Active portfolio accounts with the highest remaining risk balances.</p>
            </div>

            <x-chama-table :headers="['Chama Member Name', 'Pending Exposure Balance']">
                @foreach($largestOutstanding as $loan)
                    <tr class="hover:bg-red-50/10 transition border-l-2 border-red-500">
                        <td class="p-3.5 font-bold text-gray-800 text-xs">
                            {{ $loan->borrower->full_name }}
                        </td>
                        <td class="p-3.5 text-right font-black text-red-600 text-xs">
                            KES {{ number_format($loan->balance, 2) }}
                        </td>
                    </tr>
                @endforeach
            </x-chama-table>
        </div>

    </div>

   

    {{-- RISK MANAGEMENT AGING ANALYSIS --}}
    <div class="space-y-3 mt-6">
        <div class="px-1">
            <h2 class="text-sm font-bold text-gray-800">Portfolio Aging Default Analysis</h2>
            <p class="text-xs text-gray-400">Categorised credit exposure based on chronological missed schedule periods.</p>
        </div>

        <x-chama-table :headers="['Missed Timeline Bucket Category', 'Active Delinquent Accounts Count', 'Total Outstanding Value at Risk']">
            <tr class="hover:bg-gray-50/50 transition">
                <td class="p-3.5 text-xs font-semibold text-gray-700">1 - 30 Days Late</td>
                <td class="p-3.5 text-xs text-gray-500 font-bold">{{ $days30 }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-bold text-amber-600">KES {{ number_format($amount30, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition">
                <td class="p-3.5 text-xs font-semibold text-gray-700">31 - 60 Days Late</td>
                <td class="p-3.5 text-xs text-gray-500 font-bold">{{ $days60 }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-bold text-orange-600">KES {{ number_format($amount60, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition">
                <td class="p-3.5 text-xs font-semibold text-gray-700">61 - 90 Days Late</td>
                <td class="p-3.5 text-xs text-gray-500 font-bold">{{ $days90 }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-bold text-red-500">KES {{ number_format($amount90, 2) }}</td>
            </tr>
            <tr class="hover:bg-red-50/30 transition border-l-4 border-red-600 font-bold bg-red-50/5">
                <td class="p-3.5 text-xs text-red-800 font-black">90+ Days Critical Default</td>
                <td class="p-3.5 text-xs text-red-900 font-black">{{ $days90plus }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-black text-red-700">KES {{ number_format($amount90plus, 2) }}</td>
            </tr>
        </x-chama-table>
    </div>




    <!-- TABS -->
    <div class="flex gap-3 border-b pb-2 text-sm">

        <button @click="tab = 'applications'"
            :class="tab === 'applications' ? 'border-b-2 border-blue-600 text-blue-600' : ''"
            class="px-3 py-2">
            Loan Applications
        </button>

        <button @click="tab = 'review'"
            :class="tab === 'review' ? 'border-b-2 border-indigo-600 text-indigo-600' : ''"
            class="px-3 py-2">
            Review Queue
        </button>

        <button @click="tab = 'active'"
            :class="tab === 'active' ? 'border-b-2 border-green-600 text-green-600' : ''"
            class="px-3 py-2">
            Active Loans
        </button>

        <button @click="tab = 'overdue'"
            :class="tab === 'overdue' ? 'border-b-2 border-red-600 text-red-600' : ''"
            class="px-3 py-2">
            Overdue Loans
        </button>

        <button @click="tab = 'completed'"
            :class="tab === 'completed' ? 'border-b-2 border-gray-600 text-gray-600' : ''"
            class="px-3 py-2">
            Completed Loans
        </button>

    </div>

    
    <!-- APPLICATIONS -->
    <div
        x-show="tab === 'applications'"
        class="bg-white rounded-xl shadow overflow-hidden"
    >

        <div class="p-4 border-b flex justify-between items-center">

            <div>

                <h3 class="font-semibold text-gray-700">
                    Loan Applications Queue
                </h3>

                <p class="text-sm text-gray-500">
                    Pending applications awaiting review decision
                </p>

            </div>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-gray-100 text-gray-600">

                    <tr>

                        <th class="px-4 py-3 text-left">
                            Borrower
                        </th>

                    <th class="px-4 py-3 text-left">
                        Amount
                    </th>

                    <th class="px-4 py-3 text-left">
                        Date Applied
                    </th>

                    <th class="px-4 py-3 text-left">
                        Score
                    </th>

                    <th class="px-4 py-3 text-left">
                        Recommendation
                    </th>

                    <!--<th class="px-4 py-3 text-left">
                        Status
                    </th>-->

                    <th class="px-4 py-3 text-left">
                        Actions
                    </th>

                </tr>

            </thead>

            <tbody>

            @forelse($applications as $loan)

                <tr class="border-b hover:bg-gray-50">

                    <td class="px-4 py-3 font-medium">
                        {{ $loan->borrower->full_name }}
                    </td>

                    <td class="px-4 py-3">
                        KES {{ number_format($loan->amount) }}
                    </td>

                    <td class="px-4 py-3">
                        {{ \Carbon\Carbon::parse($loan->loan_date)->format('d M Y') }}
                    </td>

                    <!-- SCORE BADGE -->
                    <td class="px-4 py-3">

                        @if($loan->credit_score >= 80)

                            <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-semibold">
                                {{ $loan->credit_score }} - EXCELLENT
                            </span>

                        @elseif($loan->credit_score >= 60)

                            <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full text-xs font-semibold">
                                {{ $loan->credit_score }} - FAIR
                            </span>

                        @else

                            <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">
                                {{ $loan->credit_score }} - RISK
                            </span>

                        @endif

                    </td>

                    <!-- RECOMMENDATION BADGE -->
                    <td class="px-4 py-3">

                        @if($loan->system_recommendation == 'auto_approved')

                            <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-semibold">
                                AUTO APPROVED
                            </span>

                        @elseif($loan->system_recommendation == 'auto_rejected')

                            <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">
                                AUTO REJECTED
                            </span>

                        @else

                            <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full text-xs font-semibold">
                                UNDER REVIEW
                            </span>

                        @endif

                    </td>


                        <td class="px-3 py-2" x-data="{ openApproveModal: false, openRejectModal: false }">
                            <div class="flex items-center gap-2">
        
                                <!-- View and Edit buttons -->
                                <a href="{{ route('loans.show', $loan->id) }}" 
                                    class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 rounded text-xs">
                                        View
                                </a>
        
                                <a href="{{ route('loans.edit', $loan->id) }}" 
                                    class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-xs">
                                        Edit
                                </a>

                                <!-- Trigger Buttons to open popups -->
                                <button @click="openApproveModal = true" 
                                    class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                        Approve
                                </button>

                                <button @click="openRejectModal = true" 
                                    class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                        Reject
                                </button>

                            </div>

                            <!-- ========================================== -->
                                    <!-- 🟢 THE APPROVE MODAL POPUP -->
                            <!-- ========================================== -->
                            <div x-show="openApproveModal" x-cloak 
                                class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 animate-fadeIn">
                                <div class="bg-white w-full max-w-md rounded-xl shadow-xl p-6" 
                                    @click.away="openApproveModal = false">
                                <h3 class="text-base font-bold text-gray-800 mb-2">Approve Loan Application</h3>
                                <p class="text-xs text-gray-500 mb-4">Confirm processing for member loan request.</p>

                                <form action="{{ route('loans.approve', $loan->id) }}" method="POST" class="space-y-4">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                        Approval Justification Note *
                                    </label>
                                    <textarea name="action_note" rows="3" required 
                                        placeholder="Type the reason or justification notes here..." 
                                        class="w-full text-xs p-2 border rounded-lg focus:ring-green-500">
                                    </textarea>
                                </div>

                                <div class="flex justify-end gap-2 text-xs">
                                    <button 
                                        type="button" @click="openApproveModal = false" 
                                        class="px-4 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">
                                            Cancel
                                    </button>
                                    <button 
                                        type="submit" 
                                        class="px-4 py-2 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700">
                                            Confirm Approval
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- ========================================== -->
                                <!-- 🔴 THE REJECT MODAL POPUP -->
                    <!-- ========================================== -->
                    <div x-show="openRejectModal" x-cloak 
                        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 animate-fadeIn">
                        <div class="bg-white w-full max-w-md rounded-xl shadow-xl p-6" @click.away="openRejectModal = false">
                        <h3 class="text-base font-bold text-gray-800 mb-2">Reject Loan Application</h3>
                        <p class="text-xs text-gray-500 mb-4">Denying application request records.</p>

                        <form action="{{ route('loans.reject', $loan->id) }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PATCH')

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Rejection Explanation Note *
                            </label>
                            <textarea 
                                name="action_note" rows="3" required 
                                placeholder="Type the official rejection reason details here..." 
                                class="w-full text-xs p-2 border rounded-lg focus:ring-red-500">
                            </textarea>
                        </div>

                        <div class="flex justify-end gap-2 text-xs">
                            <button 
                                type="button" @click="openRejectModal = false" 
                                class="px-4 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">
                                    Cancel
                            </button>
                            <button 
                                type="submit" 
                                class="px-4 py-2 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700">
                                    Confirm Reject
                            </button>
                        </div>
                    </form>
        </div>
    </div>
</td>



                </tr>

            @empty

                <tr>

                    <td
                        colspan="7"
                        class="px-4 py-6 text-center text-gray-500"
                    >
                        No applications found.
                    </td>

                </tr>

                @endforelse

                </tbody>

            </table>

        </div>

    </div>


   <!-- REVIEW QUEUE -->
    <div
        x-show="tab === 'review'"
        class="bg-white rounded-xl shadow overflow-hidden"
    >

    <div class="p-4 border-b flex justify-between items-center">

        <div>

            <h3 class="font-semibold text-gray-700">
                Treasurer Review Queue
            </h3>

            <p class="text-sm text-gray-500">
                Approved loans awaiting disbursement
            </p>

        </div>

    </div>

    <div class="overflow-x-auto">

        <table class="w-full text-sm">

            <thead class="bg-gray-100 text-gray-600">

                <tr>

                    <th class="px-4 py-3 text-left">
                        Borrower
                    </th>

                    <th class="px-4 py-3 text-left">
                        Amount Applied
                    </th>

                    <th class="px-4 py-3 text-left">
                        Date Applied
                    </th>

                    <th class="px-4 py-3 text-left">
                        Status
                    </th>

                    <th class="px-4 py-3 text-left">
                        Actions
                    </th>

                </tr>

            </thead>

            <tbody>

            @forelse($reviewQueue as $loan)

                <tr class="border-b hover:bg-gray-50">

                    <td class="px-4 py-3 font-medium">
                        {{ $loan->borrower->full_name }}
                    </td>

                    <td class="px-4 py-3">
                        KES {{ number_format($loan->amount) }}
                    </td>

                    <td class="px-4 py-3">
                        {{ \Carbon\Carbon::parse($loan->loan_date)->format('d M Y') }}
                    </td>

                    <td class="px-4 py-3">

                        @if($loan->application_status == 'approved')

                            <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-semibold">
                                APPROVED
                            </span>

                        @elseif($loan->application_status == 'rejected')

                            <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">
                                REJECTED
                            </span>

                        @else

                            <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-xs font-semibold">
                                {{ strtoupper($loan->application_status) }}
                            </span>

                        @endif

                    </td>

                    <td class="px-4 py-3">
                    
                    <div class="flex items-center gap-2 flex-wrap">

                        <a
                            href="{{ route('loans.show', $loan->id) }}"
                            class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 rounded text-xs"
                        >
                            View
                        </a>

                        <a
                            href="{{ route('loans.edit', $loan->id) }}"
                            class="bg-yellow-600 hover:bg-green-700 text-white px-3 py-2 rounded text-xs"
                        >
                            Edit
                        </a>


    <!-- DISBURSE -->
    @if($loan->canDisburse())

        <form
            action="{{ route('loans.disburse', $loan->id) }}"
            method="POST"
        >

            @csrf
            @method('PATCH')

            <button
                class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg text-xs"
            >
                Disburse
            </button>

        </form>

        @else

            <span class="text-gray-400 text-xs">
                Not Eligible
            </span>

        @endif
</div>
</td>

                </tr>

        @empty

                    <tr>

                        <td
                        colspan="5"
                        class="px-4 py-6 text-center text-gray-500"
                        >
                            No loans awaiting disbursement.
                        </td>

                    </tr>

        @endforelse

                </tbody>

            </table>

        </div>

    </div>

    <!-- ACTIVE LOANS -->
    <div x-show="tab === 'active'" class="bg-white rounded-xl shadow overflow-hidden">

        <div class="p-4 border-b flex justify-between items-center">

            <div>
                <h3 class="font-semibold text-gray-700">
                    Active Loan Portfolio
                </h3>

                <p class="text-sm text-gray-500">
                    Disbursed and currently servicing loans
                </p>
            </div>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-gray-100 text-gray-600">

                    <tr>

                        <th class="px-4 py-3 text-left">Borrower</th>

                        <th class="px-4 py-3 text-left">Amount</th>

                        <th class="px-4 py-3 text-left">Interest</th>

                        <th class="px-4 py-3 text-left">Total Payable</th>

                        <th class="px-4 py-3 text-left">Balance</th>

                        <th class="px-4 py-3 text-left">Due Date</th>

                        <th class="px-4 py-3 text-left">Actions</th>

                    </tr>

                </thead>

            <tbody>

            @forelse($activeLoans as $loan)

                <tr class="border-b hover:bg-gray-50">

                    <td class="px-4 py-3 font-medium">
                        {{ $loan->borrower->full_name }}
                    </td>

                    <td class="px-4 py-3">
                        KES {{ number_format($loan->amount) }}
                    </td>

                    <td class="px-4 py-3 text-indigo-600">
                        KES {{ number_format($loan->interest_amount) }}
                    </td>

                    <td class="px-4 py-3 font-semibold">
                        KES {{ number_format($loan->total_payable) }}
                    </td>

                    <td class="px-4 py-3 text-red-600 font-semibold">
                        KES {{ number_format($loan->balance) }}
                    </td>

                    <td class="px-4 py-3">
                        {{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}
                    </td>

                    <td class="px-4 py-3">

                        <div class="flex gap-2">

                            @if(!$loan->isCompleted())

                            <a
                                href="{{ route('loans.show', $loan->id) }}"
                                class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 rounded text-xs"
                            >
                                View
                            </a>

                            <a
                                href="{{ route('repayments.create', ['loan_id' => $loan->id]) }}"
                                class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs"
                            >
                                Repay
                            </a>

                            @endif

                                <!--<a
                                    href="{{ route('loans.edit', $loan->id) }}"
                                    class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-xs"
                                >
                                    Edit
                                </a>-->

                            <a
                                href="{{ route('repayments.show', $loan->id) }}"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-xs"
                            >
                                Statement
                            </a>

                            <a
                                href="{{ route('loans.schedule', $loan->id) }}"
                                class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded text-xs"
                            >
                                Schedule
                            </a>

                        </div>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="8" class="px-4 py-6 text-center text-gray-500">
                        No active loans found.
                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

</div>

    <!-- OVERDUE LOANS -->
    <div
        x-show="tab === 'overdue'"
        class="bg-white rounded-xl shadow overflow-hidden"
    >

        <div class="p-4 border-b flex justify-between items-center">

            <div>

                <h3 class="font-semibold text-red-600">
                    Overdue Loans
                </h3>

                <p class="text-sm text-gray-500">
                    Loans requiring collections follow-up
                </p>

            </div>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-red-50 text-gray-700">

                    <tr>

                        <th class="px-4 py-3 text-left">
                            Borrower
                        </th>

                        <th class="px-4 py-3 text-left">
                            Amount Borrowed
                        </th>

                        <th class="px-4 py-3 text-left">
                            Amount Paid
                        </th>

                        <th class="px-4 py-3 text-left">
                            Pending Balance
                        </th>

                        <th class="px-4 py-3 text-left">
                            Last Repayment
                        </th>

                        <th class="px-4 py-3 text-left">
                            Penalty
                        </th>

                        <th class="px-4 py-3 text-left">
                            Actions
                        </th>

                    </tr>

                </thead>

                <tbody>

                @forelse($overdueLoans as $loan)

                <tr class="border-b hover:bg-red-50">

                    <td class="px-4 py-3 font-medium">
                        {{ $loan->borrower->full_name }}
                    </td>

                    <td class="px-4 py-3">
                        KES {{ number_format($loan->amount) }}
                    </td>

                    <td class="px-4 py-3 text-green-600 font-semibold">
                        KES {{ number_format($loan->totalRepaid()) }}
                    </td>

                    <td class="px-4 py-3 text-red-600 font-bold">
                        KES {{ number_format($loan->balance) }}
                    </td>

                    <td class="px-4 py-3">

                        @if($loan->lastRepayment())

                            {{ \Carbon\Carbon::parse(
                                $loan->lastRepayment()->payment_date
                            )->format('d M Y') }}

                        @else

                            <span class="text-gray-400">
                                No repayment
                            </span>

                        @endif

                    </td>

                    <td class="px-4 py-3 text-orange-600 font-semibold">

                        @if($loan->penalty_amount > 0)

                            KES {{ number_format($loan->penalty_amount) }}

                        @else

                            -

                        @endif

                    </td>

                    <td class="px-4 py-3">

                        <div class="flex gap-2">

                            <a
                                href="{{ route('loans.show', $loan->id) }}"
                                class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 rounded text-xs"
                            >
                                View
                            </a>

                            <!--<a
                                href="{{ route('repayments.create', ['loan_id' => $loan->id]) }}"
                                class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs"
                            >
                                Repay
                            </a>-->

                            <a
                                href="{{ route('repayments.show', $loan->id) }}"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-xs"
                            >
                                Statement
                            </a>

                            @if(!$loan->isCompleted())

                                <a
                                    href="{{ route('repayments.create', ['loan_id' => $loan->id]) }}"
                                    class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs"
                                >
                                    Repay
                                </a>

                            @endif

                        </div>

                    </td>

                </tr>

            @empty

                <tr>

                    <td
                        colspan="7"
                        class="px-4 py-6 text-center text-gray-500"
                    >
                        No overdue loans found.
                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

</div>

    <!-- COMPLETED LOANS -->
    <div
        x-show="tab === 'completed'"
        class="bg-white rounded-xl shadow overflow-hidden"
    >

        <div class="p-4 border-b flex justify-between items-center">

            <div>

                <h3 class="font-semibold text-green-600">
                    Completed Loans
                </h3>

                <p class="text-sm text-gray-500">
                    Fully serviced and closed loans
                </p>

            </div>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-green-50 text-gray-700">

                    <tr>

                        <th class="px-4 py-3 text-left">
                            Borrower
                        </th>

                        <th class="px-4 py-3 text-left">
                            Amount Borrowed
                        </th>

                    <th class="px-4 py-3 text-left">
                        Total Paid
                    </th>

                    <th class="px-4 py-3 text-left">
                        Duration
                    </th>

                    <th class="px-4 py-3 text-left">
                        Status
                    </th>

                    <th class="px-4 py-3 text-left">
                        Actions
                    </th>

                </tr>

            </thead>

            <tbody>

            @forelse($completedLoans as $loan)

                <tr class="border-b hover:bg-green-50">

                    <td class="px-4 py-3 font-medium">
                        {{ $loan->borrower->full_name }}
                    </td>

                    <td class="px-4 py-3">
                        KES {{ number_format($loan->amount) }}
                    </td>

                    <td class="px-4 py-3 text-green-600 font-bold">
                        KES {{ number_format($loan->totalRepaid()) }}
                    </td>

                    <td class="px-4 py-3">
                        {{ $loan->duration_months }} Months
                    </td>

                    <td class="px-4 py-3">

                        <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-semibold">
                            COMPLETED
                        </span>

                    </td>

                    <td class="px-4 py-3">

                    <a
    href="{{ route('loans.show', $loan->id) }}"
    class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 rounded text-xs"
>
    View
</a>

                        <a
                            href="{{ route('repayments.show', $loan->id) }}"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-xs"
                        >
                            Statement
                        </a>

                    </td>

                </tr>

            @empty

                <tr>

                    <td
                        colspan="6"
                        class="px-4 py-6 text-center text-gray-500"
                    >
                        No completed loans found.
                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

</div>


<!-- CREATE LOAN MODAL -->
<div
    x-show="openCreate"
    class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    x-cloak
>
    <div class="bg-white w-full max-w-lg rounded-xl shadow p-6">

        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold">New Loan Application</h2>

            <button @click="openCreate = false" class="text-gray-500 text-xl">
                &times;
            </button>
        </div>

        <form method="POST" action="{{ route('loans.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="text-sm">Borrower</label>
                <select name="borrower_id" class="w-full border rounded p-2">
                    @foreach($borrowers as $borrower)
                        <option value="{{ $borrower->id }}">
                            {{ $borrower->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-sm">Amount</label>
                <input name="amount" type="number" class="w-full border rounded p-2">
            </div>

            <div>
                <label class="block text-sm font-medium">Application Date</label>
                <input type="date" name="loan_date" value="{{ date('Y-m-d') }}" class="w-full border rounded-lg p-2" required>
            </div>

            <div>
                <label class="block text-sm font-medium">Interest Rate (%)</label>
                <input type="text" value="8" 
                    class="w-full border rounded-lg p-2 bg-gray-100 text-gray-500"
                    readonly
                >
            </div>

            <!--<div>
                <label class="block text-sm font-medium">Application Date</label>
                <input type="date" name="loan_date" value="{{ old('loan_date', date('Y-m-d')) }}" 
                class="w-full border rounded-lg p-2">
            </div>

            <div>
                <label class="block text-sm font-medium">Interest Rate (%)</label>
                    <div class="flex items-center">
                        <input type="number" value="8" disabled class="w-full border rounded-lg p-2 bg-gray-100">
                    <input type="hidden" name="interest_rate" value="8"> </div>
            </div>-->

            <!--<div>
                <label class="text-sm">Interest Rate (%)</label>
                <input name="interest_rate" type="number" class="w-full border rounded p-2">
            </div>-->

            <div>
                <label class="text-sm">Duration (Months)</label>
                <input name="duration_months" type="number" class="w-full border rounded p-2">
            </div>

            <div class="flex justify-end gap-2">
                <button type="button"
                        @click="openCreate = false"
                        class="px-4 py-2 border rounded">
                    Cancel
                </button>

                <button class="px-4 py-2 bg-blue-600 text-white rounded">
                    Submit Application
                </button>
            </div>
        </form>

    </div>
</div>



<script>
    // Helper function to create styled charts
    function createLoanChart(elementId, type, label, labels, data, color) {
        return new Chart(document.getElementById(elementId), {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: data,
                    backgroundColor: color + '80', // Adds 50% opacity
                    borderColor: color,
                    borderWidth: 1,
                    tension: 0.3 // Adds slight curve to lines
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: true } }
            }
        });
    }

    // Initialize Charts
    createLoanChart(
        'applicationsChart', 'bar', 'Applications', 
        @json($applicationsTrend->pluck('month')), 
        @json($applicationsTrend->pluck('total')), 
        '#3b82f6' // Tailwind Blue-500
    );

    createLoanChart(
        'disbursementChart', 'bar', 'Disbursements', 
        @json($disbursementsTrend->pluck('month')), 
        @json($disbursementsTrend->pluck('total')), 
        '#10b981' // Tailwind Emerald-500
    );

    createLoanChart(
        'repaymentChart', 'line', 'Repayments', 
        @json($repaymentsTrend->pluck('month')), 
        @json($repaymentsTrend->pluck('total')), 
        '#6366f1' // Tailwind Indigo-500
    );
</script>


</div>

@endsection
