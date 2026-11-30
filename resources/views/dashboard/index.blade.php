@extends('layouts.erp')

@section('title', 'Dashboard')

@section('content')

<div class="space-y-6">

    <!-- REAL-TIME WELFARE ACTIVITY PULSE PANEL -->
<div class="bg-white p-6 rounded-xl shadow border border-gray-100">
    <div class="flex justify-between items-center mb-4">
        <div>
            <h2 class="font-bold text-gray-800 text-base">Live Welfare Activity Pulse</h2>
            <p class="text-xs text-gray-500">Quick oversight on pending group emergencies and milestone applications.</p>
        </div>
        <a href="{{ route('welfare.index') }}" class="text-xs text-blue-600 hover:underline font-semibold">View All Claims →</a>
    </div>

    <!-- Quick Mini Grid Metrics Matrix -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @php
            $pendingCount = \App\Models\WelfareClaim::where('status', 'pending')->count();
            $approvedThisMonth = \App\Models\WelfareClaim::where('status', 'approved')->where('reviewed_at', 'like', now()->format('Y-m').'%')->sum('amount_approved');
            $recentClaim = \App\Models\WelfareClaim::with('member')->latest()->first();
        @endphp

        <!-- Metric 1: Pending Actions -->
        <div class="bg-amber-50/50 p-3 rounded-lg border border-amber-100 text-xs">
            <span class="block text-gray-500 font-medium">Awaiting Committee Vote</span>
            <span class="text-lg font-black text-amber-700 mt-1 block">{{ $pendingCount }} Requests</span>
        </div>

        <!-- Metric 2: Monthly Disbursed Relief -->
        <div class="bg-emerald-50/50 p-3 rounded-lg border border-emerald-100 text-xs">
            <span class="block text-gray-500 font-medium">Paid Welfare This Month</span>
            <span class="text-lg font-black text-emerald-700 mt-1 block">KES {{ number_format($approvedThisMonth, 2) }}</span>
        </div>

        <!-- Metric 3: Latest Event Alert -->
        <div class="bg-blue-50/50 p-3 rounded-lg border border-blue-100 text-xs">
            <span class="block text-gray-500 font-medium">Latest Log Entry</span>
            <span class="font-bold text-blue-900 truncate mt-1 block max-w-[180px]">
                @if($recentClaim)
                    {{ $recentClaim->member->name ?? 'User' }} ({{ ucfirst($recentClaim->claim_type) }})
                @else
                    No entries logged yet
                @endif
            </span>
        </div>
    </div>
</div>


    {{-- KPI ROW --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500 text-sm">Total Contributions</p>
            <h2 class="text-2xl font-bold text-green-600">
                KES {{ number_format($totalContributions) }}
            </h2>
        </div>

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500 text-sm">Paid Members</p>
            <h2 class="text-2xl font-bold text-blue-600">
                {{ $paidCount }}
            </h2>
        </div>

        <div class="bg-white p-6 rounded-xl shadow">
            <p class="text-gray-500 text-sm">Pending Members</p>
            <h2 class="text-2xl font-bold text-red-600">
                {{ $pendingCount }}
            </h2>
        </div>

    </div>

    {{-- TABLE GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- PAID --}}
        <div class="bg-white rounded-xl shadow p-5">

            <h3 class="font-semibold text-green-700 mb-4">Paid Members</h3>

            <table class="w-full text-sm">
                <thead class="text-left text-gray-500 border-b">
                    <tr>
                        <th class="py-2">Name</th>
                        <th class="py-2">Amount</th>
                    </tr>
                </thead>

                <tbody>
                @forelse($paidMembers as $member)
                    <tr class="border-b">
                        <td class="py-2">
                            {{ $member->borrower->firstname }} {{ $member->borrower->lastname }}
                        </td>
                        <td class="py-2">
                            KES {{ number_format($member->amount) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="py-3 text-gray-400">
                            No data
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

        </div>

        {{-- PENDING --}}
        <div class="bg-white rounded-xl shadow p-5">

            <h3 class="font-semibold text-red-700 mb-4">Pending Members</h3>

            <table class="w-full text-sm">
                <tbody>
                @forelse($pendingMembers as $member)
                    <tr class="border-b">
                        <td class="py-2">
                            {{ $member->firstname }} {{ $member->lastname }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="py-3 text-gray-400">
                            No data
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

        </div>

    </div>

</div>

@endsection
