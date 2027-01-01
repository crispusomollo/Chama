@extends('layouts.erp')

@section('title', 'Edit Sitting Details')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Edit Sitting: {{ $meeting->sitting_number }}</h2>
            <p class="text-xs text-gray-500 mt-0.5">Update schedule, venue, presiding officials, or agenda.</p>
        </div>
        <a href="{{ route('governance.show', $meeting) }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200">
            &larr; Back to Sitting Dossier
        </a>
    </div>

    <form method="POST" action="{{ route('governance.update', $meeting) }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sitting Reference # *</label>
                <input type="text" name="sitting_number" value="{{ old('sitting_number', $meeting->sitting_number) }}" required
                       class="w-full rounded-xl border-gray-200 text-sm font-bold">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-700 mb-1">Sitting Title *</label>
                <input type="text" name="title" value="{{ old('title', $meeting->title) }}" required
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sitting Type *</label>
                <select name="meeting_type" class="w-full rounded-xl border-gray-200 text-sm">
                    @foreach(['regular' => 'Regular Sitting', 'agm' => 'AGM', 'sgm' => 'SGM', 'committee' => 'Committee', 'emergency' => 'Emergency'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('meeting_type', $meeting->meeting_type) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Date *</label>
                <input type="date" name="meeting_date" value="{{ old('meeting_date', $meeting->meeting_date->format('Y-m-d')) }}" required
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Start Time</label>
                <input type="time" name="start_time" value="{{ old('start_time', $meeting->start_time) }}"
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Required Quorum *</label>
                <input type="number" name="quorum_required" min="1" value="{{ old('quorum_required', $meeting->quorum_required) }}" required
                       class="w-full rounded-xl border-gray-200 text-sm font-bold">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Mode *</label>
                <select name="location_type" class="w-full rounded-xl border-gray-200 text-sm">
                    @foreach(['physical' => 'Physical Venue', 'virtual' => 'Virtual Link', 'hybrid' => 'Hybrid'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('location_type', $meeting->location_type) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Status *</label>
                <select name="status" class="w-full rounded-xl border-gray-200 text-sm">
                    @foreach(['scheduled' => 'Scheduled', 'in_progress' => 'In Progress', 'finalized' => 'Finalized', 'cancelled' => 'Cancelled'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('status', $meeting->status) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Venue or Link</label>
                <input type="text" name="venue_or_link" value="{{ old('venue_or_link', $meeting->venue_or_link) }}"
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Presiding Chairperson</label>
                <select name="chairperson_id" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">-- Select Member --</option>
                    @foreach($activeMembers as $m)
                        <option value="{{ $m->id }}" {{ old('chairperson_id', $meeting->chairperson_id) == $m->id ? 'selected' : '' }}>
                            {{ $m->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Recording Secretary</label>
                <select name="secretary_id" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">-- Select Member --</option>
                    @foreach($activeMembers as $m)
                        <option value="{{ $m->id }}" {{ old('secretary_id', $meeting->secretary_id) == $m->id ? 'selected' : '' }}>
                            {{ $m->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Notice & Sitting Agenda</label>
            <textarea name="agenda" rows="5" class="w-full rounded-xl border-gray-200 text-sm">{{ old('agenda', $meeting->agenda) }}</textarea>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="{{ route('governance.show', $meeting) }}" class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold">Cancel</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-gray-800">Save Changes</button>
        </div>
    </form>
</div>
@endsection

