@extends('layouts.erp')

@section('title', 'Chama Credit Standing Rankings')

@section('content')
<div class="space-y-6">

    <div>
        <h2 class="font-bold text-gray-800 text-base">Chama Membership Risk Assessment Matrix</h2>
        <p class="text-xs text-gray-500">Live directory ranking all borrowers based on their monthly contribution consistencies and repayment health parameters.</p>
    </div>

    <!-- LOGS DATA TABLE CARD -->
    <div class="bg-white p-6 rounded-xl shadow border border-gray-100">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 uppercase font-bold border-b border-gray-100">
                        <th class="p-3">Rank No</th>
                        <th class="p-3">Member Details</th>
                        <th class="p-3">Contact Details</th>
                        <th class="p-3 text-center">Calculated Credit Rating Score</th>
                        <th class="p-3">System Risk Tier Grade Status</th>
                        <th class="p-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-medium">
                    @forelse($rankedMembers as $index => $member)
                        <tr class="hover:bg-gray-50/50">
                            <td class="p-3 font-mono text-gray-400 text-sm font-bold">
                                #{{ $index + 1 }}
                            </td>
                            <td class="p-3 font-bold text-gray-900 text-sm">
                                {{ $member->full_name }}
                            </td>
                            <td class="p-3">
                                <div>{{ $member->contact_no }}</div>
                                <div class="text-gray-400 text-[10px] font-normal">{{ $member->email }}</div>
                            </td>
                            <td class="p-3 text-center">
                                <div class="font-black text-base text-slate-800">{{ $member->score }} <span class="text-[10px] font-bold text-gray-400">/100</span></div>
                                <!-- Visual Micro Slider Track -->
                                <div class="w-24 bg-gray-100 h-1.5 rounded-full overflow-hidden mx-auto mt-1 shadow-inner">
                                    <div class="h-full bg-{{ $member->color }}-500" style="width: {{ $member->score }}%"></div>
                                </div>
                            </td>
                            <td class="p-3">
                                <span class="px-2.5 py-1 rounded-full font-bold bg-{{ $member->color }}-50 text-{{ $member->color }}-700 border border-{{ $member->color }}-200 uppercase text-[9px] tracking-wider shadow-xs">
                                    {{ $member->grade }}
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <a href="{{ route('borrowers.show', $member->id) }}" class="text-blue-600 hover:underline text-xs font-semibold">
                                    View Member Profile →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400 italic">No member profiles logged into database registries.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

