@extends('layouts.erp')

@section('title', 'Social Welfare Claims')

@section('content')
<div class="space-y-6">

    <!-- FLASH MESSAGES ALERT -->
    @if(session('success'))
        <div class="p-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 rounded shadow-sm text-sm">
            ✅ {{ session('success') }}
        </div>
    @endif

    <!-- REAL-TIME WELFARE FUND LIMIT PROTECTION MONITOR -->
<!-- REAL-TIME WELFARE FUND LIMIT PROTECTION MONITOR -->
@php
    // 1. Sum up your existing insurance ledger credits
    $insuranceCredits = \App\Models\InsuranceLedger::sum('credit');
    
    // 2. 🔥 NEW: Sum up incoming funding deposits specifically tagged as 'welfare' type entries
    // (Assumes your contributions table filters by a column like 'contribution_type')
    $welfareContributions = \App\Models\Contribution::where('contribution_type', 'welfare')->sum('amount');
    
    // Gross available capital combined pool balance
    $grossFunded = $insuranceCredits + $welfareContributions;
    
    // Subtract total approved payout extractions
    $grossSpent  = \App\Models\WelfareClaim::where('status', 'approved')->sum('amount_approved');
    $netSafeLimit = $grossFunded - $grossSpent;
    
    $percentUsed = $grossFunded > 0 ? min(100, round(($grossSpent / $grossFunded) * 100)) : 0;
    $percentLeft = 100 - $percentUsed;
@endphp




<div class="bg-white p-5 rounded-xl shadow border {{ $netSafeLimit < 5000 ? 'border-red-200 bg-red-50/10' : 'border-gray-100' }} mb-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Operational Welfare Fund Limits</h3>
            <div class="flex items-baseline gap-2 mt-1">
                <span class="text-2xl font-black tracking-tight {{ $netSafeLimit < 5000 ? 'text-red-600' : 'text-gray-900' }}">
                    KES {{ number_format($netSafeLimit, 2) }}
                </span>
                <span class="text-xs font-bold text-gray-500">Available Reserve Balance Limit</span>
            </div>

            
        </div>

        
        
        <!-- Live Distribution Visual Progress Track Indicators -->
        <div class="flex-1 max-w-md w-full">
            <div class="flex justify-between text-[11px] font-bold text-gray-500 mb-1">
                <span>Disbursed Relief: {{ $percentUsed }}%</span>
                <span>Remaining Buffer: {{ $percentLeft }}%</span>
            </div>
            
            <!-- Progress Bar Frame Container -->
            <div class="w-full bg-gray-100 h-2.5 rounded-full overflow-hidden flex shadow-inner">
                <div class="bg-red-500 h-full transition-all duration-500" style="width: {{ $percentUsed }}%"></div>
                <div class="bg-emerald-500 h-full transition-all duration-500" style="width: {{ $percentLeft }}%"></div>
            </div>

            
        </div>
    </div>
    
    <!-- Safety Warning Flag Overlay Alerts -->
    @if($netSafeLimit < 5000)
        <div class="mt-3 text-[11px] font-bold text-red-700 flex items-center gap-1.5 animate-pulse">
            ⚠️ Liquidity Alert: Capital reserve limits are low. Please review pending disbursements or request temporary contribution supplements.
        </div>
    @endif
</div>


    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- SIDE 1: CLAIM REQUEST FORM CARD -->
        <div class="bg-white p-6 rounded-xl shadow border border-gray-100 h-fit">
            <h2 class="font-bold text-gray-800 text-base mb-1">Request Welfare Payout</h2>
            <p class="text-xs text-gray-500 mb-4">Submit your milestone or emergency event claims to the committee.</p>

            <form action="{{ route('welfare.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- DYNAMIC MEMBER SELECT WITH SEARCH FILTER -->
                @if(Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test') 
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Select Beneficiary Member</label>
                        
                        <!-- Search Input Box -->
                        <input type="text" 
                               id="member_search" 
                               placeholder="🔍 Type name to filter (e.g. Chris, Mwenye Kiti)..." 
                               class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 mb-2 p-2 bg-gray-50 font-medium">

                        <!-- Select Dropdown Menu -->
                        <select name="member_id" id="member_select" required class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            <option value="" disabled selected>-- Choose Member --</option>
                            @foreach($members as $member)
                                <!-- 🛡️ STRUCTURAL PROTECTION: Disables entry row if account status reflects inactive/exited parameters -->
                                @if(strtolower($member->borrower_status ?? 'active') === 'active')
                                    <option value="{{ $member->id }}">{{ $member->firstname }} {{ $member->lastname }}</option>
                                @else
                                    <option value="{{ $member->id }}" disabled class="text-gray-300 bg-gray-50 italic select-none">
                                        👤 {{ $member->firstname }} {{ $member->lastname }} [🔒 LOCKED / EXITED ACCOUNT]
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>


    <!-- JAVASCRIPT FILTER ENGINE -->
    <script>
        document.getElementById('member_search').addEventListener('input', function() {
            const filterValue = this.value.toLowerCase();
            const selectMenu = document.getElementById('member_select');
            const options = selectMenu.options;

            for (let i = 1; i < options.length; i++) {
                const text = options[i].text.toLowerCase();
                if (text.includes(filterValue)) {
                    options[i].style.display = ""; 
                } else {
                    options[i].style.display = "none"; 
                }
            }
        });
    </script>
@endif




                
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Welfare Event Category</label>
                    <select name="claim_type" required class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                        <option value="bereavement">Bereavement Support</option>
                        <option value="wedding">Wedding Contribution</option>
                        <option value="graduation">Graduation Gift</option>
                        <option value="medical_emergency">Medical Emergency Fund</option>
                        <option value="other">Other Welfare Request</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Amount Requested (KES)</label>
                    <input type="number" name="amount_requested" placeholder="e.g. 20000" min="1" required class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Supporting Description Details</label>
                    <textarea name="description" rows="3" required placeholder="Provide event dates, context, or notes for the committee..." class="w-full text-sm border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Upload Support Document (PDF/Image)</label>
                    <input type="file" name="attachment" class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-4 rounded-lg shadow transition">
                    🚀 Submit Claim Application
                </button>
            </form>
        </div>

        <!-- SIDE 2: HISTORICAL DATABASE LOG TRACKER -->
                <!-- SIDE 2: HISTORICAL DATABASE LOG TRACKER -->
        <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow border border-gray-100">
            <h2 class="font-bold text-gray-800 text-base mb-1">Claims Activity Registry</h2>
            <p class="text-xs text-gray-500 mb-4">Real-time processing log tracking approvals, balances, and file verification.</p>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 uppercase font-bold border-b border-gray-100">
                            <th class="p-3">Member / Event</th>
                            <th class="p-3">Requested Amount</th>
                            <th class="p-3">Approved Amount</th>
                            <th class="p-3 text-center">Status Badge</th>
                            @if(Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test') 
                                <th class="p-3 text-right">Committee Review Actions</th> 
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($claims as $claim)
                            <tr class="hover:bg-slate-50/40 transition duration-150">
                                <td class="p-3">
                                    <div class="font-bold text-gray-900">
                                        👤 {{ $claim->member ? ($claim->member->firstname . ' ' . $claim->member->lastname) : 'Chama Participant' }}
                                    </div>
                                    <div class="text-gray-400 capitalize text-[11px] mt-0.5">{{ str_replace('_', ' ', $claim->claim_type) }}</div>
                                </td>
                                <td class="p-3 font-semibold font-mono text-gray-600">KES {{ number_format($claim->amount_requested, 2) }}</td>
                                <td class="p-3 font-semibold font-mono text-emerald-600">
                                    {{ $claim->status === 'approved' ? 'KES ' . number_format($claim->amount_approved, 2) : '--' }}
                                </td>
                                
                                <td class="p-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono border shadow-3xs {{ $claim->status === 'approved' ? 'bg-green-50 text-green-700 border-green-200' : ($claim->status === 'rejected' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-amber-50 text-amber-700 border-amber-200') }}">
                                        {{ $claim->status }}
                                    </span>
                                </td>
                                
                                @if(Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test')
                                    <td class="p-3 text-right">
                                        @if($claim->status === 'pending')
                                            <div class="flex justify-end gap-1.5" id="action-buttons-{{ $claim->id }}">
                                                <a href="{{ route('welfare.review', $claim->id) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-2.5 py-1.5 rounded text-[10px] shadow-sm inline-flex items-center gap-1 transition">
                                                    🔍 Review Claim
                                                </a>

                                                
                                            </div>

                                            <div id="review-form-{{ $claim->id }}" class="hidden mt-2 bg-gray-50 p-2.5 rounded-lg border border-gray-200 text-left max-w-xs ml-auto shadow-sm">
                                                <form action="{{ route('welfare.decide', $claim->id) }}" method="POST" class="space-y-2">
                                                    @csrf
                                                    <input type="hidden" name="action" id="form-action-{{ $claim->id }}" value="approve">

                                                    <div id="amount-box-{{ $claim->id }}">
                                                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-0.5">Approved Amount (KES)</label>
                                                        <input type="number" name="amount_approved" value="{{ $claim->amount_requested }}" min="0" class="w-full text-xs p-1 border-gray-300 rounded focus:ring-1 focus:ring-blue-500 font-bold font-mono">
                                                    </div>

                                                    <div id="reason-box-{{ $claim->id }}" class="hidden">
                                                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-0.5">Reason for Rejection</label>
                                                        <textarea name="rejection_reason" placeholder="State reason..." class="w-full text-xs p-1 border-gray-300 rounded focus:ring-1 focus:ring-blue-500 font-medium" rows="2"></textarea>
                                                    </div>

                                                    <div class="flex justify-end gap-1 text-[10px] font-bold">
                                                        <button type="button" onclick="cancelReview({{ $claim->id }})" class="text-gray-500 hover:underline px-2 py-1">Cancel</button>
                                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-2 py-1 rounded shadow-sm">Submit Decision</button>
                                                    </div>
                                                </form>
                                            </div>
                                        @else
                                            @if($claim->status === 'approved')
                                                <a href="{{ route('welfare.receipt', $claim->id) }}" target="_blank" class="bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 font-bold px-2.5 py-1.5 rounded text-[10px] inline-flex items-center gap-1 shadow-3xs transition">
                                                    🖨️ Print Receipt
                                                </a>
                                            @else
                                                <span class="text-gray-400 italic text-[11px] font-medium font-mono">CLOSED [DECLINED]</span>
                                            @endif
                                        @endif
                                    </td>
                                @else
                                    <td class="p-3 text-right">
                                        @if($claim->status === 'approved')
                                            <a href="{{ route('welfare.receipt', $claim->id) }}" target="_blank" class="text-blue-600 hover:underline text-[11px] font-bold tracking-tight">
                                                📥 Download Receipt
                                            </a>
                                        @else
                                            <span class="text-gray-400 italic font-medium font-mono">--</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-gray-400 italic font-medium">No historical welfare claim entry records located in ledger files.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100 text-xs font-semibold text-gray-500">
                {{ $claims->links() }}
            </div>
            
        </div>

    </div>
</div>

<script>
function toggleReviewForm(id, actionType) {
    document.getElementById('action-buttons-' + id).classList.add('hidden');
    document.getElementById('review-form-' + id).classList.remove('hidden');
    
    document.getElementById('form-action-' + id).value = actionType;
    
    if (actionType === 'approve') {
        document.getElementById('amount-box-' + id).classList.remove('hidden');
        document.getElementById('reason-box-' + id).classList.add('hidden');
    } else {
        document.getElementById('amount-box-' + id).classList.add('hidden');
        document.getElementById('reason-box-' + id).classList.remove('hidden');
    }
}

function cancelReview(id) {
    document.getElementById('action-buttons-' + id).classList.remove('hidden');
    document.getElementById('review-form-' + id).classList.add('hidden');
}
</script>
@endsection

