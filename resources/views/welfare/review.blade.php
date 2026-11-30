@extends('layouts.erp')

@section('title', 'Review Welfare Application Workflow')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    
    <div class="flex items-center justify-between">
        <a href="{{ route('welfare.index') }}" class="text-xs font-semibold text-gray-600 hover:text-gray-900 flex items-center gap-1">
            ⬅️ Back to Application List
        </a>
        <span class="px-3 py-1 text-xs font-bold rounded-full uppercase bg-amber-100 text-amber-800 border border-amber-200">
            Awaiting Committee Vetting
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- COLUMN 1 & 2: APPLICATION DOSSIER DETAILS -->
        <div class="md:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow border border-gray-100">
                <h2 class="font-bold text-gray-800 text-base mb-4 border-b border-gray-100 pb-2">Application Details</h2>
                
                <div class="grid grid-cols-2 gap-4 text-xs mb-4">
                    <div>
                        <span class="block text-gray-400 font-medium">Applicant Member</span>
                        <span class="font-bold text-gray-900 text-sm">{{ $claim->member->firstname }} {{ $claim->member->lastname }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-medium">Welfare Category</span>
                        <span class="font-bold text-blue-900 capitalize text-sm">{{ str_replace('_', ' ', $claim->claim_type) }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-medium">Amount Requested</span>
                        <span class="font-bold text-gray-900 text-sm">KES {{ number_format($claim->amount_requested, 2) }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-medium">Submission Date</span>
                        <span class="font-medium text-gray-800">{{ $claim->created_at->format('M d, Y') }}</span>
                    </div>
                </div>

                <div class="text-xs bg-gray-50 p-4 rounded-lg border border-gray-100 mb-4">
                    <span class="block font-bold text-gray-500 uppercase text-[9px] mb-1">Applicant's Case Explanation Memo</span>
                    <p class="text-gray-700 italic">"{{ $claim->description }}"</p>
                </div>

                <!-- ATTACHMENT VERIFICATION SCREEN -->
                <div class="text-xs">
                    <span class="block font-bold text-gray-500 uppercase text-[9px] mb-2">Supporting Proof Documentation</span>
                    @if($claim->attachment_path)
                        <div class="p-3 border border-gray-200 rounded-lg flex items-center justify-between bg-blue-50/30">
                            <span class="text-gray-600 font-medium truncate max-w-xs">📂 {{ basename($claim->attachment_path) }}</span>
                            <a href="{{ asset('storage/' . $claim->attachment_path) }}" target="_blank" class="bg-blue-600 text-white font-bold px-3 py-1.5 rounded text-[11px] shadow-sm hover:bg-blue-700">
                                View Full Document
                            </a>
                        </div>
                    @else
                        <div class="p-4 border border-dashed border-gray-200 rounded-lg text-center text-gray-400 italic bg-gray-50">
                            No external supporting files or certificates uploaded for this request.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- COLUMN 3: DECISION PANEL FORM (ALIGNED WITH LOAN WORKFLOW) -->
        <div class="bg-white p-6 rounded-xl shadow border border-gray-100 h-fit">
            <h2 class="font-bold text-gray-800 text-base mb-4 border-b border-gray-100 pb-2">Decision Desk</h2>
            
            <form action="{{ route('welfare.decide', $claim->id) }}" method="POST" class="space-y-4">
                @csrf
                @hasanyrole('admin|treasurer')
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Vetting Action</label>
                    <select name="status" id="workflow_status" onchange="handleWorkflowFields()" required class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                        <option value="approved">✔️ Grant Approval</option>
                        <option value="rejected">❌ Decline Application</option>
                    </select>
                </div>

                <!-- Dynamic field for Approval Amount -->
                <div id="workflow_amount_box">
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Approved Payout Amount (KES)</label>
                    <input type="number" name="amount_approved" value="{{ $claim->amount_requested }}" min="0" required class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <p class="text-[10px] text-gray-400 mt-1">You can reduce this amount based on pool bylaws if needed.</p>
                </div>

                <!-- Dynamic field for Rejection Notes -->
                <div id="workflow_reason_box" class="hidden">
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Reason for Rejection</label>
                    <textarea name="rejection_reason" placeholder="State standard grounds for decline..." class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500" rows="3"></textarea>
                </div>

                @endhasanyrole

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Internal Committee Notes (Optional)</label>
                    <textarea name="review_notes" placeholder="Add confidential minutes notes..." class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500" rows="2"></textarea>
                </div>

                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2.5 px-4 rounded-lg shadow transition">
                    💾 Commit Workflow Decision
                </button>
            </form>
        </div>

    </div>
</div>

<!-- WORKFLOW SYNC JAVASCRIPT FIELD SWITCHER -->
<script>
function handleWorkflowFields() {
    const status = document.getElementById('workflow_status').value;
    const amountBox = document.getElementById('workflow_amount_box');
    const reasonBox = document.getElementById('workflow_reason_box');
    
    if (status === 'approved') {
        amountBox.classList.remove('hidden');
        reasonBox.classList.add('hidden');
    } else {
        amountBox.classList.add('hidden');
        reasonBox.classList.remove('hidden');
    }
}
</script>
@endsection

