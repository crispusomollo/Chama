<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chama Management System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<body class="bg-gray-100 font-sans">

<style>
[x-cloak] { display: none !important; }
</style>

<div class="flex h-screen">

    {{-- SIDEBAR --}}
    <aside class="w-64 bg-gray-900 text-white flex flex-col">

    <div class="p-5 text-xl font-bold border-b border-gray-700">
        Chama Platform
    </div>

{{-- REORGANIZED SLIM SIDEBAR MENU --}}
<nav class="flex-1 p-6 space-y-5 text-sm overflow-y-auto">

    <!-- 1. DASHBOARD (Visible to All Roles) -->
    <a href="{{ route('dashboard') }}"
       class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('dashboard*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
        <span>📊</span> <span>Dashboard</span>
    </a>

    <!-- ADMINISTRATIVE AND MANAGEMENT PORTALS (Hidden completely from regular Members) -->
    @hasanyrole('admin|treasurer|secretary|auditor')
        <!-- 2. MEMBERS AREA -->
        <a href="{{ route('borrowers.master_register') }}"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('borrowers*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>👥</span> <span>Members</span>
        </a>

        <!-- 3. CONTRIBUTIONS ENGINE -->
        <a href="{{ route('contributions.ledger') }}"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('contributions*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>📥</span> <span>Contributions</span>
        </a>

        <!-- 4. LOANS LIFECYCLE DESK -->
        <a href="/loans/list"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('loans*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>💰</span> <span>Loans</span>
        </a>

        <!-- 5. FINANCIALS CONTROL HUB -->
        <a href="/financials"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('financials*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>⚖️</span> <span>Financials</span>
        </a>

                <!-- 6. ANALYTICS REPORTS -->
        <a href="{{ route('reports.index') }}"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('reports*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>📋</span> <span>Reports</span>
        </a>

        <!-- 6B. GOVERNANCE & SITTINGS -->
        <a href="{{ route('governance.index') }}"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('governance*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>🏛️</span> <span>Governance</span>
        </a>

    @endhasanyrole

    <!-- 7. SYSTEM SETTINGS (Restricted Exclusively to Root Admin Accounts) -->
    @hasrole('admin')
        <a href="/settings"
           class="flex items-center gap-4 px-4 py-2.5 rounded hover:bg-gray-800 transition {{ request()->is('settings*') ? 'bg-gray-800 font-bold' : 'text-gray-300' }}">
            <span>⚙️</span> <span>Settings</span>
        </a>
    @endhasrole

    <!-- 8. LOGOUT CONTROL ACTION (Visible to All Roles) -->
    <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-gray-800 mt-2">
        @csrf
        <button type="submit" class="w-full text-left px-4 py-2.5 text-red-400 hover:bg-red-950/30 rounded-lg transition font-medium flex items-center gap-4">
            <span>🚪</span> <span>Logout</span>
        </button>
    </form>

</nav>



    <div class="p-3 border-t border-gray-700 text-xs text-gray-400">
        Chama System v1.2.5
    </div>

</aside>

        {{-- MAIN AREA (🔥 REFACTORED: NO WRAPPER OVERFLOW TO ALLOW INNER STICKY SEGMENTS) --}}
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-gray-100">

        {{-- 1. 🔥 FIXED TOP UTILITY BAR (STAYS PINNED TO THE TOP SCREEN BOUNDS) --}}
        <div class="bg-white shadow px-6 py-4 flex justify-between items-center flex-shrink-0 z-40">
            <h1 class="text-lg font-semibold text-gray-700">
                @yield('title', 'ERP')
            </h1>

            <div class="flex items-center gap-4">
                
                <!-- ALPINE ALERTS POPOVER COMPONENT -->
                <div x-data="{ openAlerts: false }" class="relative">
                    
                    <button @click="openAlerts = !openAlerts" class="relative p-2 text-gray-500 hover:text-gray-700 focus:outline-none flex items-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>

                        @php
                            $unreadNotifications = \DB::table('notifications')->where('read', 0)->orderByDesc('created_at')->get();
                            $unreadCount = $unreadNotifications->count();
                        @endphp

                        @if($unreadCount > 0)
                            <span class="absolute top-1 right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-red-600 rounded-full">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div 
                        x-show="openAlerts" 
                        @click.away="openAlerts = false"
                        x-cloak
                        class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-gray-100 z-50 overflow-hidden"
                    >
                        <div class="p-3 border-b bg-gray-50 flex justify-between items-center">
                            <span class="font-bold text-sm text-gray-700">System Notifications</span>
                            <span class="text-xs text-blue-600 font-semibold">{{ $unreadCount }} Unread</span>
                        </div>

                        <div class="max-h-64 overflow-y-auto divide-y divide-gray-100">
                            @forelse($unreadNotifications as $alert)
                                <div class="p-3 hover:bg-gray-50 transition-colors">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $alert->type === 'loan_approved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                            {{ str_replace('_', ' ', $alert->type) }}
                                        </span>
                                        <span class="text-[10px] text-gray-400">
                                            {{ \Carbon\Carbon::parse($alert->created_at)->diffForHumans() }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-600 leading-normal">
                                        {{ $alert->message }}
                                    </p>
                                </div>
                            @empty
                                <div class="p-6 text-center text-gray-400 text-xs">
                                    No new notification alerts found.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="text-sm text-gray-500 font-medium">
                    {{ auth()->user()->name ?? '' }}
                </div>

            </div>
        </div>

        {{-- DYNAMIC ALERTS DISPATCH COVERS --}}
        <div class="px-6 pt-4 flex-shrink-0 z-30">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-transition class="bg-green-100 border border-green-400 text-green-700 px-4 py-2.5 rounded-xl flex justify-between items-center text-xs font-bold shadow-xs">
                    <span>{{ session('success') }}</span>
                    <button @click="show = false" class="text-green-700 font-bold text-base">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" x-transition class="bg-red-100 border border-red-400 text-red-700 px-4 py-2.5 rounded-xl flex justify-between items-center text-xs font-bold shadow-xs">
                    <span>{{ session('error') }}</span>
                    <button @click="show = false" class="text-red-700 font-bold text-base">&times;</button>
                </div>
            @endif
        </div>

        {{-- 2. 🔥 INNER SCROLL PANEL (ALLOWS VIEWS TO SCROLL BENEATH FIXED TOP BOUNDS) --}}
        <div class="flex-1 overflow-y-auto px-6 pb-6 space-y-6 scroll-smooth">
            @yield('content')
        </div>

    </main>

</div>

</body>
</html>
