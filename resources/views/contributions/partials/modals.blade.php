{{-- CREATE MODAL --}}
<div x-show="openCreate"
     class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
     x-cloak>

    <div @click.away="openCreate = false"
         class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6">

        <h2 class="text-xl font-bold mb-4">New Contribution</h2>

        <form method="POST" action="{{ route('contributions.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Member</label>
                <select name="borrower_id" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500" required>
                    <option value="">Select Member</option>
                    @foreach($borrowers as $b)
                        <option value="{{ $b->id }}">
                            {{ $b->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Amount (KES)</label>
                <input type="number" name="amount" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500" required>
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Contribution Date</label>
                <input type="date" name="contribution_date" value="{{ now()->format('Y-m-d') }}" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500" required>
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Contribution Type</label>
                <select name="type" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500">
                    <option value="monthly">Monthly</option>
                    <option value="welfare">Welfare</option>
                    <option value="registration">Registration</option>
                </select>
            </div>

            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 mt-2">
                <div class="flex items-start gap-3">
                    <div class="flex items-center h-5">
                        <input type="checkbox" name="clear_historical" id="clear_historical" value="1" {{ old('clear_historical') ? 'checked' : '' }} class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer">
                    </div>
                    <div>
                        <label for="clear_historical" class="text-sm font-semibold text-gray-700 block cursor-pointer">
                            Clear Pre-Enrollment Arrears
                        </label>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Check this if the member is voluntarily bringing extra money to purchase historical shares for months before their official registration date.
                        </p>
                    </div>
                </div>
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Notes</label>
                <textarea name="notes" rows="3" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500" placeholder="Add optional transaction remarks..."></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="openCreate = false" class="px-4 py-2 border rounded-lg text-sm font-medium hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition">
                    Save Contribution
                </button>
            </div>
        </form>
    </div>
</div>


{{-- EDIT MODAL --}}
<div x-show="openEdit"
     class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
     x-cloak>

    <div @click.away="openEdit = false"
         class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6">

        <h2 class="text-xl font-bold mb-4">Edit Contribution</h2>

        <form :action="'/contributions/' + selectedContribution.id" method="POST" class="space-y-4" x-if="selectedContribution">
            @csrf
            @method('PUT')

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Amount (KES)</label>
                <input type="number" name="amount" x-model="selectedContribution.amount" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500">
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Contribution Date</label>
                <input type="date" name="contribution_date" x-model="selectedContribution.contribution_date" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500">
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Status</label>
                <select name="status" x-model="selectedContribution.status" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500">
                    <option value="paid">Paid</option>
                    <option value="partial">Partial</option>
                    <option value="pending">Pending</option>
                </select>
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Type</label>
                <select name="type" x-model="selectedContribution.type" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500">
                    <option value="monthly">Monthly</option>
                    <option value="welfare">Welfare</option>
                    <option value="registration">Registration Fee</option>
                </select>
            </div>

            <div>
                <label class="text-sm text-gray-600 block font-semibold mb-1">Notes</label>
                <textarea name="notes" rows="3" x-model="selectedContribution.notes" class="w-full border rounded-lg p-2 text-sm focus:ring-1 focus:ring-blue-500"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="openEdit = false" class="px-4 py-2 border rounded-lg text-sm font-medium hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition">
                    Update Contribution
                </button>
            </div>
        </form>
    </div>
</div>

