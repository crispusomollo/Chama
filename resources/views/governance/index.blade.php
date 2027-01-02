@extends('layouts.erp')

@section('title', 'Governance & Sittings Command Desk')

@section('content')
<div class="space-y-6">

    {{-- TOP HEADER & ACTIONS --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-indigo-600">
                <span>🏛️ Secretariat & Board Operations</span>
            </div>
            <h2 class="text-2xl font-extrabold text-gray-900 mt-1">Governance & Sittings Register</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Schedule sittings, capture roll call & minutes, track resolutions, and enforce attendance fine obligations.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('governance.fines.index') }}"
               class="px-4 py-2.5 rounded-xl border border-amber-200 bg-amber-50 text-amber-800 text-xs font-bold hover:bg-amber-100 transition flex items-center gap-2">
                <span>⚖️ Attendance Fines Ledger</span>
            </a>

            @hasanyrole('admin|secretary')
                <a href="{{ route('governance.create') }}"
                   class="px-5 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-gray-800 shadow-sm transition flex items-center gap-2">
                    <span>+ Schedule New Sitting</span>
                </a>
            @endhasanyrole
        </div>
    </div>

    {{-- KPI SUMMARY CARDS --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Sittings Logged</div>
            <div class="text-2xl font-extrabold text-gray-900 mt-2">{{ number_format($totalSittings) }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Historical & active sittings</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-blue-500">Scheduled / In Progress</div>
            <div class="text-2xl font-extrabold text-blue-700 mt-2">{{ number_format($upcomingSittings) }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Awaiting finalization</div>
        </div>

        <a href="{{ route('governance.actions.index') }}" class="bg-white rounded-2xl p-5 border border-purple-100 shadow-sm hover:border-purple-300 transition block">
            <div class="text-xs font-bold uppercase tracking-wider text-purple-600">Open Action Items</div>
            <div class="text-2xl font-extrabold text-purple-700 mt-2">{{ number_format($openActionItems) }}</div>
            <div class="text-[11px] text-purple-600 font-semibold mt-1">Click to track & complete &rarr;</div>
        </a>


        <a href="{{ route('governance.fines.index') }}" class="bg-white rounded-2xl p-5 border border-amber-100 shadow-sm hover:border-amber-300 transition block">
            <div class="text-xs font-bold uppercase tracking-wider text-amber-600">Unpaid Attendance Fines</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-2">{{ $currency }} {{ number_format($unpaidFinesTotal, 2) }}</div>
            <div class="text-[11px] text-amber-600 font-semibold mt-1">Click to review & settle &rarr;</div>
        </a>
    </div>

    {{-- FILTER BAR --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="GET" action="{{ route('governance.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search sitting #, title, venue..."
                   class="rounded-xl border-gray-200 text-xs focus:ring-indigo-500 focus:border-indigo-500">

            <select name="meeting_type" class="rounded-xl border-gray-200 text-xs">
                <option value="ALL">All Sitting Types</option>
                <option value="regular" {{ request('meeting_type') === 'regular' ? 'selected' : '' }}>Regular Sitting</option>
                <option value="agm" {{ request('meeting_type') === 'agm' ? 'selected' : '' }}>Annual General Meeting (AGM)</option>
                <option value="sgm" {{ request('meeting_type') === 'sgm' ? 'selected' : '' }}>Special General Meeting (SGM)</option>
                <option value="committee" {{ request('meeting_type') === 'committee' ? 'selected' : '' }}>Executive Committee</option>
                <option value="emergency" {{ request('meeting_type') === 'emergency' ? 'selected' : '' }}>Emergency Sitting</option>
            </select>

            <select name="status" class="rounded-xl border-gray-200 text-xs">
                <option value="ALL">All Statuses</option>
                <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="finalized" {{ request('status') === 'finalized' ? 'selected' : '' }}>Finalized & Locked</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-indigo-600 text-white text-xs font-bold rounded-xl px-4 py-2 hover:bg-indigo-700 transition">
                    Filter
                </button>
                <a href="{{ route('governance.index') }}" class="px-3 py-2 bg-gray-100 text-gray-600 text-xs font-bold rounded-xl hover:bg-gray-200 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- SITTINGS TABLE --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
                        <table class="w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase font-bold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left w-1/3">Sitting # &amp; Title</th>
                        <th class="px-5 py-3.5 text-left w-1/4">Date, Time &amp; Venue</th>
                        <th class="px-5 py-3.5 text-center">Quorum</th>
                        <th class="px-5 py-3.5 text-center">Resolutions / Tasks</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($meetings as $meeting)
                        <tr class="hover:bg-gray-50/70 transition">
                            {{-- SIT-2027-001 | REGULAR above Meeting Title --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold">
                                    <span class="text-indigo-600 font-mono">{{ $meeting->sitting_number ?? 'SIT-' . $meeting->id }}</span>
                                    <span class="text-gray-300">|</span>
                                    <span class="uppercase text-gray-500 tracking-wide">{{ str_replace('_', ' ', $meeting->meeting_type) }}</span>
                                </div>
                                <div class="font-extrabold text-gray-900 text-sm mt-0.5">{{ $meeting->title }}</div>
                            </td>

                            {{-- Date | Time | Mode above Venue / Link --}}
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold text-gray-800">
                                    <span>{{ $meeting->meeting_date->format('d M Y') }}</span>
                                    <span class="text-gray-300">|</span>
                                    <span class="text-gray-600 font-semibold">
                                        {{ $meeting->start_time ? \Carbon\Carbon::parse($meeting->start_time)->format('h:i A') : 'Time TBD' }}
                                    </span>
                                    <span class="text-gray-300">|</span>
                                    <span class="text-indigo-600">{{ ucfirst($meeting->location_type) }}</span>
                                </div>
                                @if($meeting->venue_or_link)
                                    <div class="text-[11px] text-gray-400 mt-0.5 truncate max-w-xs">{{ $meeting->venue_or_link }}</div>
                                @endif
                            </td>

                            {{-- Quorum Verification --}}
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <div class="font-extrabold text-gray-900">
    {{ $meeting->present_count }} / {{ $meeting->attendances->count() }}
    <span class="text-[10px] font-semibold text-gray-500">(Min {{ $meeting->quorum_required }})</span>
</div>

                                @if($meeting->quorum_met)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">QUORUM MET</span>
                                @else
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">PENDING</span>
                                @endif
                            </td>

                            {{-- Resolutions & Tasks --}}
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <div class="font-semibold text-gray-700">{{ $meeting->resolutions_count }} Resolutions</div>
                                <div class="text-[11px] text-purple-600 font-semibold mt-0.5">{{ $meeting->pending_actions_count }} Open Tasks</div>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @php
                                    $badge = match($meeting->status) {
                                        'finalized'   => 'bg-emerald-100 text-emerald-800',
                                        'in_progress' => 'bg-blue-100 text-blue-800',
                                        'cancelled'   => 'bg-red-100 text-red-700',
                                        default       => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $badge }}">
                                    {{ str_replace('_', ' ', $meeting->status) }}
                                </span>
                            </td>

                            {{-- Actions pushed to far right --}}
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('governance.show', $meeting) }}"
                                   class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 font-bold hover:bg-indigo-100 transition">
                                    Open Sitting
                                </a>

                                <a href="{{ route('governance.minutes.pdf', $meeting) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 font-bold hover:bg-gray-200 transition"
                                   title="Download Minutes PDF">
                                    PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                No sittings recorded yet. Click <strong>+ Schedule New Sitting</strong> to create the first record.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>

        @if($meetings->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $meetings->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
