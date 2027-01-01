@extends('layouts.erp')

@section('title', 'Sitting Dossier — ' . ($meeting->sitting_number ?? 'SIT-' . $meeting->id))

@section('content')
<div x-data="{ tab: 'rollcall', showFinalizeModal: false }" class="space-y-6">

    {{-- SITTING HEADER CARD --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-indigo-100 text-indigo-700">
                        {{ $meeting->sitting_number ?? 'SIT-' . $meeting->id }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-gray-100 text-gray-700">
                        {{ str_replace('_', ' ', $meeting->meeting_type) }}
                    </span>
                    @php
                        $statusColors = match($meeting->status) {
                            'finalized'   => 'bg-emerald-100 text-emerald-800',
                            'in_progress' => 'bg-blue-100 text-blue-800',
                            'cancelled'   => 'bg-red-100 text-red-700',
                            default       => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold uppercase {{ $statusColors }}">
                        {{ str_replace('_', ' ', $meeting->status) }}
                    </span>
                    @if($quorumReached)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            ✓ Quorum Met ({{ $presentCount }}/{{ $meeting->quorum_required }})
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-red-50 text-red-700 border border-red-200">
                            ⚠ Quorum Shortfall ({{ $presentCount }}/{{ $meeting->quorum_required }})
                        </span>
                    @endif
                </div>

                <h2 class="text-2xl font-extrabold text-gray-900 mt-2">{{ $meeting->title }}</h2>

                <div class="flex flex-wrap gap-x-6 gap-y-1 text-xs text-gray-500 mt-2">
                    <span>📅 <strong>{{ $meeting->meeting_date->format('D, d M Y') }}</strong>
                        @if($meeting->start_time) at {{ \Carbon\Carbon::parse($meeting->start_time)->format('h:i A') }} @endif
                    </span>
                    <span>📍 {{ ucfirst($meeting->location_type) }}: <strong>{{ $meeting->venue_or_link ?? 'Not specified' }}</strong></span>
                    <span>🪑 Chair: <strong>{{ $meeting->chairperson?->full_name ?? 'Unassigned' }}</strong></span>
                    <span>✍️ Secretary: <strong>{{ $meeting->secretary?->full_name ?? 'Unassigned' }}</strong></span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('governance.index') }}"
                   class="px-3.5 py-2 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200 transition">
                    &larr; All Sittings
                </a>

                <a href="{{ route('governance.minutes.pdf', $meeting) }}"
                   class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold hover:bg-indigo-100 transition">
                    📄 Export Minutes PDF
                </a>

                @hasanyrole('admin|secretary')
                    @if($meeting->status !== 'finalized')
                        <a href="{{ route('governance.edit', $meeting) }}"
                           class="px-3.5 py-2 rounded-xl bg-gray-100 text-gray-800 text-xs font-bold hover:bg-gray-200 transition">
                            Edit Details
                        </a>

                        <button type="button" @click="showFinalizeModal = true"
                                class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 shadow-sm transition">
                            🔒 Finalize Sitting
                        </button>
                    @endif
                @endhasanyrole
            </div>
        </div>

        {{-- NAVIGATION TABS --}}
        <div class="flex flex-wrap gap-2 mt-6 pt-4 border-t border-gray-100">
            <button type="button" @click="tab = 'rollcall'"
                    :class="tab === 'rollcall' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                👥 Roll Call & Fines ({{ $meeting->attendances->count() }})
            </button>

            <button type="button" @click="tab = 'minutes'"
                    :class="tab === 'minutes' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                📝 Minutes & Agenda
            </button>

            <button type="button" @click="tab = 'resolutions'"
                    :class="tab === 'resolutions' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                🗳️ Resolutions & Voting ({{ $meeting->resolutions->count() }})
            </button>

            <button type="button" @click="tab = 'actions'"
                    :class="tab === 'actions' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                ✅ Action Items ({{ $meeting->actionItems->count() }})
            </button>
        </div>
    </div>

    {{-- ======================================================================= --}}
    {{-- TAB 1: ROLL CALL & ATTENDANCE FINES                                     --}}
    {{-- ======================================================================= --}}
    <div x-show="tab === 'rollcall'" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-gray-900">Member Attendance Roll Call</h3>
                <p class="text-xs text-gray-500">
                    Policy fine rates: <strong>Late = {{ $currency }} {{ number_format($activeRule->meeting_lateness_fine ?? 100, 2) }}</strong> &bull;
                    <strong>Absent (Unexcused) = {{ $currency }} {{ number_format($activeRule->meeting_absence_fine ?? 250, 2) }}</strong>.
                    Fines remain unpaid obligations until settled via the Fines Ledger.
                </p>
            </div>

            <div class="flex gap-3 text-xs font-bold">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700">
                    Present: {{ $meeting->attendances->where('status', 'present')->count() }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700">
                    Late: {{ $meeting->attendances->where('status', 'late')->count() }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700">
                    Excused: {{ $meeting->attendances->where('status', 'excused')->count() }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700">
                    Absent: {{ $meeting->attendances->where('status', 'absent')->count() }}
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('governance.attendance.save', $meeting) }}">
            @csrf
            <div class="overflow-x-auto border border-gray-100 rounded-xl">
                <table class="min-w-full divide-y divide-gray-100 text-xs">
                    <thead class="bg-gray-50 text-gray-500 uppercase font-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">Member</th>
                            <th class="px-4 py-3 text-left">Attendance Status</th>
                            <th class="px-4 py-3 text-left">Arrival Time</th>
                            <th class="px-4 py-3 text-left">Apology / Notes</th>
                            <th class="px-4 py-3 text-right">Fine Obligation</th>
                            <th class="px-4 py-3 text-center">Fine Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($meeting->attendances as $att)
                            <tr>
                                <td class="px-4 py-3 font-bold text-gray-900">
                                    {{ $att->borrower?->full_name ?? 'Member #' . $att->borrower_id }}
                                    <div class="text-[11px] font-normal text-gray-400">{{ $att->borrower?->contact_no }}</div>
                                </td>

                                <td class="px-4 py-3">
                                    @if(auth()->user()->hasAnyRole(['admin', 'secretary']) && $meeting->status !== 'finalized')
                                        <select name="attendance[{{ $att->id }}][status]" class="rounded-lg border-gray-200 text-xs font-semibold">
                                            <option value="present" {{ $att->status === 'present' ? 'selected' : '' }}>✅ Present</option>
                                            <option value="late" {{ $att->status === 'late' ? 'selected' : '' }}>⏰ Late</option>
                                            <option value="excused" {{ $att->status === 'excused' ? 'selected' : '' }}>📩 Excused (With Apology)</option>
                                            <option value="absent" {{ $att->status === 'absent' ? 'selected' : '' }}>❌ Absent</option>
                                        </select>
                                    @else
                                        <span class="font-bold uppercase">{{ $att->status }}</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    @if(auth()->user()->hasAnyRole(['admin', 'secretary']) && $meeting->status !== 'finalized')
                                        <input type="time" name="attendance[{{ $att->id }}][arrival_time]"
                                               value="{{ $att->arrival_time }}"
                                               class="rounded-lg border-gray-200 text-xs">
                                    @else
                                        {{ $att->arrival_time ?? '—' }}
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    @if(auth()->user()->hasAnyRole(['admin', 'secretary']) && $meeting->status !== 'finalized')
                                        <input type="text" name="attendance[{{ $att->id }}][apology_reason]"
                                               value="{{ $att->apology_reason }}"
                                               placeholder="Optional apology or remark..."
                                               class="w-full rounded-lg border-gray-200 text-xs">
                                    @else
                                        {{ $att->apology_reason ?? '—' }}
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-right font-bold text-gray-900">
                                    {{ $att->fine_amount > 0 ? $currency . ' ' . number_format($att->fine_amount, 2) : '—' }}
                                </td>

                                <td class="px-4 py-3 text-center">
                                    @if($att->fine_status === 'none' || $att->fine_amount <= 0)
                                        <span class="text-gray-400">—</span>
                                    @elseif($att->fine_status === 'paid')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">PAID</span>
                                    @elseif($att->fine_status === 'waived')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600">WAIVED</span>
                                    @else
                                        <a href="{{ route('governance.fines.index') }}"
                                           class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 hover:bg-amber-200">
                                            UNPAID ({{ number_format($att->unpaid_balance, 0) }})
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @hasanyrole('admin|secretary')
                @if($meeting->status !== 'finalized')
                    <div class="flex justify-end mt-4">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-gray-800 transition">
                            💾 Save Roll Call & Assess Fines
                        </button>
                    </div>
                @endif
            @endhasanyrole
        </form>
    </div>

    {{-- ======================================================================= --}}
    {{-- TAB 2: MINUTES & MATTERS ARISING                                        --}}
    {{-- ======================================================================= --}}
    <div x-show="tab === 'minutes'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-3">
            <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider">Published Agenda</h3>
            <div class="text-xs text-gray-700 whitespace-pre-line leading-relaxed bg-gray-50 p-4 rounded-xl border border-gray-100">
                {{ $meeting->agenda ?: 'No agenda items were entered when scheduling this sitting.' }}
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <form method="POST" action="{{ route('governance.minutes.save', $meeting) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1.5">
                        Matters Arising From Previous Sitting
                    </label>
                    <textarea name="matters_arising" rows="4"
                              {{ ($meeting->status === 'finalized' || !auth()->user()->hasAnyRole(['admin', 'secretary'])) ? 'readonly' : '' }}
                              placeholder="Summarize follow-ups from the previous sitting's minutes..."
                              class="w-full rounded-xl border-gray-200 text-sm">{{ old('matters_arising', $meeting->matters_arising) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1.5">
                        Official Sitting Deliberations & Minutes
                    </label>
                    <textarea name="minutes_body" rows="12"
                              {{ ($meeting->status === 'finalized' || !auth()->user()->hasAnyRole(['admin', 'secretary'])) ? 'readonly' : '' }}
                              placeholder="Record full proceedings, financial reports presented, member deliberations, and closing remarks..."
                              class="w-full rounded-xl border-gray-200 text-sm">{{ old('minutes_body', $meeting->minutes_body) }}</textarea>
                </div>

                @hasanyrole('admin|secretary')
                    @if($meeting->status !== 'finalized')
                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-gray-800">
                                💾 Save Minutes Record
                            </button>
                        </div>
                    @endif
                @endhasanyrole
            </form>
        </div>
    </div>

    {{-- ======================================================================= --}}
    {{-- TAB 3: RESOLUTIONS & VOTING REGISTER                                    --}}
    {{-- ======================================================================= --}}
    <div x-show="tab === 'resolutions'" x-cloak class="space-y-6">
        @hasanyrole('admin|secretary')
            @if($meeting->status !== 'finalized')
                <form method="POST" action="{{ route('governance.resolutions.store', $meeting) }}"
                      class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                    @csrf
                    <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider">Record New Group Resolution / Motion</h3>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Motion / Resolution Title *</label>
                            <input type="text" name="title" required placeholder="e.g. Approval of KES 50,000 Treasury Bill Investment"
                                   class="w-full rounded-xl border-gray-200 text-xs">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Category *</label>
                            <select name="category" class="w-full rounded-xl border-gray-200 text-xs">
                                <option value="financial">Financial / Budget</option>
                                <option value="policy">Bylaws / Policy</option>
                                <option value="loan_ratification">Loan Ratification</option>
                                <option value="investment">Group Investment</option>
                                <option value="welfare">Welfare Matter</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Proposed By</label>
                            <select name="proposed_by" class="w-full rounded-xl border-gray-200 text-xs">
                                <option value="">-- Member --</option>
                                @foreach($activeMembers as $m)
                                    <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Seconded By</label>
                            <select name="seconded_by" class="w-full rounded-xl border-gray-200 text-xs">
                                <option value="">-- Member --</option>
                                @foreach($activeMembers as $m)
                                    <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-emerald-700 mb-1">Votes For</label>
                            <input type="number" name="votes_for" min="0" value="0" required class="w-full rounded-xl border-gray-200 text-xs font-bold">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-red-700 mb-1">Votes Against</label>
                            <input type="number" name="votes_against" min="0" value="0" required class="w-full rounded-xl border-gray-200 text-xs font-bold">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Abstain</label>
                            <input type="number" name="votes_abstain" min="0" value="0" required class="w-full rounded-xl border-gray-200 text-xs font-bold">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Outcome *</label>
                            <select name="outcome" class="w-full rounded-xl border-gray-200 text-xs font-bold">
                                <option value="passed">✅ Passed</option>
                                <option value="rejected">❌ Rejected</option>
                                <option value="deferred">⏸ Deferred</option>
                                <option value="proposed">📝 Proposed</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <textarea name="description" rows="2" placeholder="Resolution details or conditions..."
                                  class="w-full rounded-xl border-gray-200 text-xs"></textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700">
                            + Log Resolution
                        </button>
                    </div>
                </form>
            @endif
        @endhasanyrole

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Code & Motion</th>
                        <th class="px-4 py-3 text-left">Proposer / Seconder</th>
                        <th class="px-4 py-3 text-center">Vote Tally (For / Against / Abstain)</th>
                        <th class="px-4 py-3 text-center">Outcome</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($meeting->resolutions as $res)
                        <tr>
                            <td class="px-4 py-3.5">
                                <span class="font-bold text-indigo-600">{{ $res->resolution_code }}</span>
                                <span class="ml-1.5 px-2 py-0.5 rounded bg-gray-100 text-[10px] font-bold uppercase">{{ str_replace('_', ' ', $res->category) }}</span>
                                <div class="font-extrabold text-gray-900 mt-1">{{ $res->title }}</div>
                                @if($res->description)
                                    <div class="text-gray-500 mt-0.5">{{ $res->description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-gray-600">
                                <div>Proposed: <strong>{{ $res->proposer?->full_name ?? '—' }}</strong></div>
                                <div>Seconded: <strong>{{ $res->seconder?->full_name ?? '—' }}</strong></div>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold">
                                <span class="text-emerald-700">{{ $res->votes_for }} For</span> &bull;
                                <span class="text-red-600">{{ $res->votes_against }} Against</span> &bull;
                                <span class="text-gray-500">{{ $res->votes_abstain }} Abstain</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @php
                                    $resBadge = match($res->outcome) {
                                        'passed'   => 'bg-emerald-100 text-emerald-800',
                                        'rejected' => 'bg-red-100 text-red-700',
                                        'deferred' => 'bg-amber-100 text-amber-800',
                                        default    => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $resBadge }}">
                                    {{ $res->outcome }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                @hasanyrole('admin|secretary')
                                    @if($meeting->status !== 'finalized')
                                        <form method="POST" action="{{ route('governance.resolutions.destroy', $res) }}" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" onclick="return confirm('Remove this resolution?')"
                                                    class="text-red-600 hover:underline font-bold">Remove</button>
                                        </form>
                                    @endif
                                @endhasanyrole
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400">No resolutions recorded for this sitting yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ======================================================================= --}}
    {{-- TAB 4: ACTION ITEMS TRACKER                                             --}}
    {{-- ======================================================================= --}}
    <div x-show="tab === 'actions'" x-cloak class="space-y-6">
        @hasanyrole('admin|secretary')
            @if($meeting->status !== 'finalized')
                                <form method="POST" action="{{ route('governance.actions.store', $meeting) }}"
                      class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                    @csrf
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider">Assign Follow-Up Action Item</h3>
                        <button type="submit" class="py-2 px-4 rounded-xl bg-purple-600 text-white text-xs font-bold hover:bg-purple-700 shadow-sm transition">
                            + Assign Task
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Action Task *</label>
                            <input type="text" name="task_title" required placeholder="e.g. Obtain 3 quotations for Chama land valuation"
                                   class="w-full rounded-xl border-gray-200 text-xs">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Assigned Member</label>
                            <select name="assigned_to_borrower_id" class="w-full rounded-xl border-gray-200 text-xs">
                                <option value="">-- General Committee --</option>
                                @foreach($activeMembers as $m)
                                    <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Due Date</label>
                                <input type="date" name="due_date" class="w-full rounded-xl border-gray-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Priority</label>
                                <select name="priority" class="w-full rounded-xl border-gray-200 text-xs">
                                    <option value="normal">Normal</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>

            @endif
        @endhasanyrole

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Task</th>
                        <th class="px-4 py-3 text-left">Assignee</th>
                        <th class="px-4 py-3 text-center">Due Date</th>
                        <th class="px-4 py-3 text-center">Priority</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($meeting->actionItems as $item)
                        <tr>
                            <td class="px-4 py-3.5 font-bold {{ $item->status === 'completed' ? 'line-through text-gray-400' : 'text-gray-900' }}">
                                {{ $item->task_title }}
                            </td>
                            <td class="px-4 py-3.5 text-gray-700">{{ $item->assignee?->full_name ?? 'General Committee' }}</td>
                            <td class="px-4 py-3.5 text-center">{{ $item->due_date ? $item->due_date->format('d M Y') : '—' }}</td>
                            <td class="px-4 py-3.5 text-center uppercase font-bold text-[10px]">{{ $item->priority }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $item->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right space-x-2">
                                @hasanyrole('admin|secretary|treasurer')
                                    <form method="POST" action="{{ route('governance.actions.toggle', $item) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-indigo-600 hover:underline font-bold">
                                            {{ $item->status === 'completed' ? 'Reopen' : 'Mark Done' }}
                                        </button>
                                    </form>
                                @endhasanyrole
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-400">No follow-up action items assigned yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ======================================================================= --}}
    {{-- FINALIZE SITTING MODAL (WITH OPTIONAL EXPENSES SUB-VAULT DEDUCTION)     --}}
    {{-- ======================================================================= --}}
    <div x-show="showFinalizeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="showFinalizeModal = false" x-data="{ logExpense: false }"
             class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4">
            <h3 class="text-lg font-extrabold text-gray-900">Finalize & Lock Sitting</h3>
            <p class="text-xs text-gray-600">
                Finalizing locks the roll call and minutes for audit compliance. Any lateness or absence fines remain recorded as unpaid obligations until settled.
            </p>

            <form method="POST" action="{{ route('governance.finalize', $meeting) }}" class="space-y-4">
                @csrf

                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                    <input type="checkbox" name="log_sitting_expense" value="1" x-model="logExpense" class="rounded text-indigo-600">
                    <span class="text-xs font-bold text-gray-800">
                        Also post sitting facilitation / refreshments expense (Expenses Sub-Vault: {{ $currency }} {{ number_format($expensesVaultBalance, 2) }})
                    </span>
                </label>

                <div x-show="logExpense" class="space-y-3 p-4 rounded-xl bg-amber-50/50 border border-amber-200">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Amount ({{ $currency }})</label>
                            <input type="number" step="0.01" min="1" name="expense_amount" class="w-full rounded-xl border-gray-200 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Category</label>
                            <select name="expense_category" class="w-full rounded-xl border-gray-200 text-xs">
                                <option value="refreshments">Refreshments / Tea</option>
                                <option value="transport">Sitting Allowance / Transport</option>
                                <option value="stationery">Stationery / Printing</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Payment Method</label>
                            <select name="expense_payment_method" class="w-full rounded-xl border-gray-200 text-xs">
                                <option value="cash">Cash</option>
                                <option value="mpesa">M-Pesa</option>
                                <option value="bank_wire">Bank Transfer</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Reference #</label>
                            <input type="text" name="expense_reference" placeholder="e.g. MPESA123" class="w-full rounded-xl border-gray-200 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Expense Description</label>
                        <input type="text" name="expense_description"
                               value="Sitting {{ $meeting->sitting_number }} refreshments & facilitation"
                               class="w-full rounded-xl border-gray-200 text-xs">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showFinalizeModal = false" class="px-4 py-2 rounded-xl bg-gray-100 text-xs font-bold text-gray-700">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">
                        Confirm & Finalize Sitting
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
