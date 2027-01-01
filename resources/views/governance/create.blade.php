@extends('layouts.erp')

@section('title', 'Schedule New Sitting')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Schedule Group Sitting</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Active policy defaults: Quorum {{ $quorumPct }}% ({{ $suggestedQuorum }} members) &bull;
                Lateness Fine KES {{ number_format($activeRule->meeting_lateness_fine ?? 100, 2) }} &bull;
                Absence Fine KES {{ number_format($activeRule->meeting_absence_fine ?? 250, 2) }}
            </p>
        </div>
        <a href="{{ route('governance.index') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200">
            &larr; Back to Sittings
        </a>
    </div>

    <form method="POST" action="{{ route('governance.store') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sitting Reference # *</label>
                <input type="text" name="sitting_number" value="{{ old('sitting_number', $suggestedSittingNo) }}" required
                       class="w-full rounded-xl border-gray-200 text-sm font-bold">
                @error('sitting_number') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-700 mb-1">Sitting Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Monthly General Sitting — December 2026" required
                       class="w-full rounded-xl border-gray-200 text-sm">
                @error('title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sitting Type *</label>
                <select name="meeting_type" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="regular">Regular Sitting</option>
                    <option value="agm">Annual General Meeting (AGM)</option>
                    <option value="sgm">Special General Meeting (SGM)</option>
                    <option value="committee">Executive Committee</option>
                    <option value="emergency">Emergency Sitting</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Date *</label>
                <input type="date" name="meeting_date" value="{{ old('meeting_date', date('Y-m-d')) }}" required
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Start Time</label>
                <input type="time" name="start_time" value="{{ old('start_time', '14:00') }}"
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Required Quorum (Auto: {{ $quorumPct }}%)</label>
                <input type="text" readonly value="{{ $suggestedQuorum }} of {{ $activeMembers->count() }} Active Members"
                       class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-700 text-sm font-bold cursor-not-allowed">
            </div>

        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Mode *</label>
                <select name="location_type" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="physical">Physical Venue</option>
                    <option value="virtual">Virtual (Google Meet / Zoom)</option>
                    <option value="hybrid">Hybrid (In-Person + Online)</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-700 mb-1">Venue Address or Meeting Link</label>
                <input type="text" name="venue_or_link" value="{{ old('venue_or_link') }}"
                       placeholder="e.g. Acacia Hall, Milimani Kisumu or https://google.com..."
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Presiding Chairperson</label>
                <select name="chairperson_id" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">-- Select Member --</option>
                    @foreach($activeMembers as $m)
                        <option value="{{ $m->id }}" {{ old('chairperson_id') == $m->id ? 'selected' : '' }}>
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
                        <option value="{{ $m->id }}" {{ old('secretary_id') == $m->id ? 'selected' : '' }}>
                            {{ $m->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Notice & Sitting Agenda</label>
            <textarea name="agenda" rows="5" placeholder="1. Opening Prayer & Roll Call&#10;2. Reading & Confirmation of Previous Minutes&#10;3. Treasurer's Financial Report&#10;4. Loan Applications & Welfare Vetting&#10;5. A.O.B."
                      class="w-full rounded-xl border-gray-200 text-sm">{{ old('agenda') }}</textarea>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="{{ route('governance.index') }}" class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-gray-800 shadow-sm">
                Create Sitting & Initialize Roll Call
            </button>
        </div>
    </form>
</div>
@endsection
