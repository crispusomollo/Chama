@extends('layouts.erp')

@section('title', 'User Role Management')

@section('content')
<div class="space-y-6" x-data="{ openInvite: false, openEdit: false, editUser: {} }">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">User Role & Administrative Management</h2>
            <p class="text-xs text-gray-500 mt-0.5">Manage dashboard access authorization clearances and update system operator profiles.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('settings.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Settings Hub
            </a>
            <button @click="openInvite = true" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                + Invite System Operator
            </button>
        </div>
    </div>

    {{-- SYSTEM FEEDBACK ALERT CHIPS --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">{{ session('error') }}</div>
    @endif

    {{-- USER DIRECTORY REGISTRY LOG (STANDARDIZED REUSABLE TABLE) --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Operator Profile Details', 'Email Credentials Address', 'Spatie Security Role Clearances', 'Account Created Timeline', 'Actions Option']">
            @foreach($users as $user)
                @php
                    // Pre-grab the user's role name payload string for clean Alpine configuration parsing
                    $currentRoleName = $user->roles->first()->name ?? '';
                    $userPayload = array_merge($user->toArray(), ['role_name' => $currentRoleName]);
                @endphp
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5 font-bold text-gray-900 text-xs">👤 {{ $user->name }}</td>
                    <td class="p-3.5 text-xs text-gray-600 font-medium">{{ $user->email }}</td>
                    <td class="p-3.5">
                        @forelse($user->roles as $role)
                            <span class="px-2.5 py-0.5 rounded-full font-black bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase text-[9px] tracking-wider shadow-xs">
                                {{ $role->name }}
                            </span>
                        @empty
                            @if($user->email === 'admin@chama.test')
                                <span class="px-2.5 py-0.5 rounded-full font-black bg-blue-50 text-blue-700 border border-blue-200 uppercase text-[9px] tracking-wider">SYS ADMIN</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full font-bold bg-gray-50 text-gray-400 border border-gray-200 uppercase text-[9px]">General Staff</span>
                            @endif
                        @endforelse
                    </td>
                    <td class="p-3.5 text-xs text-gray-400 font-mono font-medium">
                        {{ $user->created_at ? $user->created_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i') }}
                    </td>
                    <td class="p-3.5 text-right font-bold text-[11px]">
                        <div class="flex justify-end items-center gap-2">
                            <!-- Edit Account Trigger Button -->
                            <button @click="openEdit = true; editUser = {{ json_encode($userPayload) }}" class="text-amber-600 hover:underline">
                                Edit
                            </button>

                            @if($user->id !== auth()->id())
                                <form action="{{ route('settings.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently revoke dashboard access and delete this operator?')" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                </form>
                            @else
                                <span class="text-gray-400 italic font-normal">Self Session (Active)</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-chama-table>
    </div>

    {{-- 🔥 MODAL 1: CREATE INVITE SYSTEM OPERATOR --}}
    <div x-show="openInvite" x-cloak class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white w-full max-w-md rounded-xl shadow-xl p-6 text-left" @click.away="openInvite = false">
            <div class="flex justify-between items-center mb-4 border-b pb-2">
                <h3 class="text-base font-bold text-gray-800">Add New Dashboard Operator</h3>
                <button @click="openInvite = false" class="text-gray-400 text-xl">&times;</button>
            </div>
            <form action="{{ route('settings.users.store') }}" method="POST" class="space-y-4 text-xs font-semibold text-gray-600">
                @csrf
                <div>
                    <label class="block mb-1">Full Legal Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Jane Doe" class="w-full border rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1">Login Email Address *</label>
                    <input type="email" name="email" required placeholder="e.g. secretary@chama.test" class="w-full border rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1">Assigned Clearance Role Level *</label>
                    <select name="role" required class="w-full border rounded-lg p-2 font-semibold bg-gray-50 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                        <option value="">-- Choose Access Group --</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ strtoupper($role->name) }} Clearance</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block mb-1">Temporary Access Code Password *</label>
                    <input type="password" name="password" required placeholder="Minimum 8 characters..." class="w-full border rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div class="flex justify-end gap-2 text-xs font-bold pt-2">
                    <button type="button" @click="openInvite = false" class="px-4 py-2 border rounded-lg text-gray-500">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg shadow-sm">Create Operator Profile</button>
                </div>
            </form>
        </div>
    </div>

        {{-- 🔥 MODAL 2: EDIT SYSTEM OPERATOR ACCOUNT --}}
    <div x-show="openEdit" x-cloak class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white w-full max-w-md rounded-xl shadow-xl p-6 text-left" @click.away="openEdit = false">
            <div class="flex justify-between items-center mb-4 border-b pb-2">
                <h3 class="text-base font-bold text-gray-800">Edit Operator Profile Details</h3>
                <button @click="openEdit = false" class="text-gray-400 text-xl">&times;</button>
            </div>
            <form :action="'/settings/users/' + editUser.id" method="POST" class="space-y-4 text-xs font-semibold text-gray-600">
                @csrf @method('PUT')
                <div>
                    <label class="block mb-1">Full Legal Name *</label>
                    <input type="text" name="name" x-model="editUser.name" required class="w-full border rounded-lg p-2 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1">Login Email Address *</label>
                    <input type="email" name="email" x-model="editUser.email" required class="w-full border rounded-lg p-2 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1">Assigned Clearance Role Level *</label>
                    <select name="role" x-model="editUser.role_name" required class="w-full border rounded-lg p-2 font-semibold bg-gray-50 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ strtoupper($role->name) }} Clearance</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block mb-1">Reset Password Access Code <span class="text-gray-400 font-normal">(Leave blank to keep current)</span></label>
                    <input type="password" name="password" placeholder="Type new secure code password..." class="w-full border rounded-lg p-2 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                
                <div class="flex justify-end gap-2 text-xs font-bold pt-2">
                    {{-- 🔥 FIXED: Closes openEdit window cleanly instead of openInvite --}}
                    <button type="button" @click="openEdit = false" class="px-4 py-2 border rounded-lg text-gray-500">
                        Cancel
                    </button>
                    {{-- 🔥 FIXED: Colored warning yellow and labeled for updating accounts --}}
                    <button type="submit" class="px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg shadow-sm">
                        Update Operator Details
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
