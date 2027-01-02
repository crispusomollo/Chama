@extends('layouts.erp')

@section('title', 'Governance Action Items Tracker')

@section('content')
<div class="space-y-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-purple-600">✅ Committee Accountability & Follow-Ups</div>
            <h2 class="text-2xl font-extrabold text-gray-900 mt-1">Sitting Action Items & Tasks Register</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Track assigned committee tasks across all sittings, monitor deadlines, and mark completed items.
            </p>
        </div>

        <a href="{{ route('governance.index') }}"
           class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200 transition">
            &larr; Back to Governance Hub
        </a>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-gray-400">Total Tasks Assigned</div>
            <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ number_format($totalTasks) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-purple-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-purple-600">Open / Pending Tasks</div>
            <div class="text-2xl font-extrabold text-purple-700 mt-1">{{ number_format($openTasks) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-red-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-red-600">Overdue Tasks</div>
            <div class="text-2xl font-extrabold text-red-700 mt-1">{{ number_format($overdueTasks) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-emerald-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-emerald-600">Completed Tasks</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($completedTasks) }}</div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="GET" action="{{ route('governance.actions.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search task or assignee..."
                   class="rounded-xl border-gray-200 text-xs">

            <select name="status" class="rounded-xl border-gray-200 text-xs">
                <option value="open" {{ request('status', 'open') === 'open' ? 'selected' : '' }}>Open / Pending</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="ALL" {{ request('status') === 'ALL' ? 'selected' : '' }}>All Tasks</option>
            </select>

            <select name="priority" class="rounded-xl border-gray-200 text-xs">
                <option value="ALL">All Priorities</option>
                <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                <option value="normal" {{ request('priority') === 'normal' ? 'selected' : '' }}>Normal</option>
                <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
            </select>

            <button type="submit" class="bg-gray-900 text-white text-xs font-bold rounded-xl px-4 py-2 hover:bg-gray-800">
                Filter Tasks
            </button>
        </form>
    </div>

    {{-- TASKS TABLE --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
                        <table class="w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase font-bold">
                    <tr>
                        <th class="px-5 py-3.5 text-left w-1/3">Action Task</th>
                        <th class="px-5 py-3.5 text-left">Sitting</th>
                        <th class="px-5 py-3.5 text-left">Assigned Member</th>
                        <th class="px-5 py-3.5 text-center">Due Date</th>
                        <th class="px-5 py-3.5 text-center">Priority</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $item)
                        @php
                            $isOverdue = $item->status !== 'completed' && $item->due_date && $item->due_date->isPast();
                        @endphp
                        <tr>
                            <td class="px-4 py-3.5 font-bold {{ $item->status === 'completed' ? 'line-through text-gray-400' : 'text-gray-900' }}">
                                {{ $item->task_title }}
                            </td>

                            <td class="px-4 py-3.5">
                                <a href="{{ route('governance.show', $item->meeting_id) }}" class="font-bold text-indigo-600 hover:underline">
                                    {{ $item->meeting?->sitting_number ?? 'SIT-' . $item->meeting_id }}
                                </a>
                                <div class="text-[11px] text-gray-400">{{ $item->meeting?->meeting_date?->format('d M Y') }}</div>
                            </td>

                            <td class="px-4 py-3.5 font-semibold text-gray-700">
                                {{ $item->assignee?->full_name ?? 'General Committee' }}
                            </td>

                            <td class="px-4 py-3.5 text-center {{ $isOverdue ? 'text-red-600 font-extrabold' : 'text-gray-600' }}">
                                {{ $item->due_date ? $item->due_date->format('d M Y') : '—' }}
                                @if($isOverdue)
                                    <div class="text-[10px] uppercase">Overdue</div>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-center">
                                @php
                                    $prioBadge = match($item->priority) {
                                        'urgent' => 'bg-red-100 text-red-700',
                                        'high'   => 'bg-amber-100 text-amber-800',
                                        'low'    => 'bg-gray-100 text-gray-600',
                                        default  => 'bg-blue-100 text-blue-700',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $prioBadge }}">
                                    {{ $item->priority }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 text-center">
                                @if($item->status === 'completed')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700">COMPLETED</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">PENDING</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @hasanyrole('admin|secretary|treasurer')
                                    <form method="POST" action="{{ route('governance.actions.toggle', $item) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
        class="px-3 py-1.5 rounded-lg font-bold transition {{ $item->status === 'completed' ? 'bg-gray-200 text-gray-800 hover:bg-gray-300' : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-xs' }}">
    {{ $item->status === 'completed' ? 'Reopen' : 'Mark Complete' }}
</button>

                                    </form>
                                @endhasanyrole
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-400">
                                No action items found matching this filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

