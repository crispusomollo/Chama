@extends('layouts.erp')

@section('title', 'Test-to-Live Data Reset Console')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- TOP HEADER BAR --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Test-to-Live Ledger Reset Console</h2>
            <p class="text-xs text-gray-500 mt-0.5">Atomically wipe dummy test transactions before onboarding live chama records while preserving system rules and user logins.</p>
        </div>
        <a href="{{ route('settings.backup') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            &larr; Back to Backup Engine
        </a>
    </div>

    @if(session('error'))
        <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- CURRENT RECORD COUNTS OVERVIEW --}}
    <div class="bg-white p-5 rounded-xl shadow border border-gray-100 space-y-3">
        <div class="border-b border-gray-100 pb-2">
            <h3 class="font-bold text-gray-800 text-sm">Current Database Record Footprint</h3>
            <p class="text-[11px] text-gray-400">All financial ledgers below will be cleared together so vault balances, shares, and schedules stay 100% synchronized at zero.</p>
        </div>

                <div class="flex flex-wrap gap-2.5 text-center">
            <div class="flex-1 min-w-[110px] py-2.5 px-3 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Members</span>
                <span class="text-base font-black font-mono text-indigo-700">{{ number_format($stats['members']) }}</span>
            </div>
            <div class="flex-1 min-w-[110px] py-2.5 px-3 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Contributions</span>
                <span class="text-base font-black font-mono text-gray-800">{{ number_format($stats['contributions']) }}</span>
            </div>
            <div class="flex-1 min-w-[110px] py-2.5 px-3 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Loans</span>
                <span class="text-base font-black font-mono text-gray-800">{{ number_format($stats['loans']) }}</span>
            </div>
            <div class="flex-1 min-w-[110px] py-2.5 px-3 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Repayments</span>
                <span class="text-base font-black font-mono text-gray-800">{{ number_format($stats['repayments']) }}</span>
            </div>
            <div class="flex-1 min-w-[110px] py-2.5 px-3 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Vault Entries</span>
                <span class="text-base font-black font-mono text-gray-800">{{ number_format($stats['vault_entries']) }}</span>
            </div>
            <div class="flex-1 min-w-[110px] py-2.5 px-3 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Sittings</span>
                <span class="text-base font-black font-mono text-purple-700">{{ number_format($stats['sittings'] ?? 0) }}</span>
            </div>
        </div>

    </div>

    {{-- WHAT IS PRESERVED VS WHAT IS CLEARED --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-4 space-y-1.5">
            <h4 class="font-black text-emerald-800 uppercase tracking-wide text-[11px]">🛡️ Preserved Configurations</h4>
            <ul class="space-y-1 text-emerald-900">
                <li>✔ Admin &amp; Committee User Logins (`users`)</li>
                <li>✔ Spatie Roles &amp; Permissions (`roles`)</li>
                <li>✔ Chama System Policy Rules (`system_rules`)</li>
                <li>✔ Reports Branding &amp; Credit Scoring Settings (`settings`)</li>
                <li>✔ Database Schema Migrations &amp; Indexes (`migrations`)</li>
                <li>✔ Automatic Pre-Reset SQLite Safety Backup</li>
            </ul>
        </div>

        <div class="bg-red-50/60 border border-red-200 rounded-xl p-4 space-y-1.5">
            <h4 class="font-black text-red-800 uppercase tracking-wide text-[11px]">🧹 Wiped Transactional Ledgers</h4>
            <ul class="space-y-1 text-red-900">
                <li>✖ Contributions, Schedules &amp; Splits (Shares / Insurance)</li>
                <li>✖ Loans, Repayment Schedules &amp; Receipts</li>
                <li>✖ Central Vault, Loan Reserve &amp; Expenses Ledgers</li>
                <li>✖ Welfare Claims, Dividends &amp; Investments</li>
                <li>✖ Governance Sittings, Roll Calls, Fines, Resolutions &amp; Tasks</li>
                <li>✖ Old Audit &amp; Notification Logs (Receipt counter resets to 1001)</li>
            </ul>
        </div>
    </div>

    {{-- AUTHORIZATION FORM --}}
    <div class="bg-white p-6 rounded-xl shadow border border-red-200">
        <form method="POST"
              action="{{ route('settings.backup.reset_execute') }}"
              onsubmit="return confirm('FINAL WARNING: Are you certain you want to wipe all transactional ledgers now? A safety backup will be saved automatically first.');"
              class="space-y-4">
            @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="p-3.5 bg-gray-50 border border-gray-200 rounded-xl">
                    <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                        <input type="checkbox" name="wipe_members" value="1" class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <div>
                            <span class="font-bold text-gray-800 block">Also delete Member Profiles (`borrowers`)</span>
                            <span class="text-[11px] text-gray-500">Leave unchecked if real chama members are already imported; check if member profiles are dummy test data.</span>
                        </div>
                    </label>
                </div>

                <div class="p-3.5 bg-gray-50 border border-gray-200 rounded-xl">
                    <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                        <input type="checkbox" name="wipe_rules" value="1" class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <div>
                            <span class="font-bold text-gray-800 block">Also delete System Policy Rules (`system_rules`)</span>
                            <span class="text-[11px] text-gray-500">Leave unchecked to keep your active contribution &amp; loan rules; check to clear test policy milestones.</span>
                        </div>
                    </label>
                </div>
            </div>


            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">
                        1. Confirm Admin Password *
                    </label>
                    <input type="password"
                           name="admin_password"
                           required
                           placeholder="Enter your administrator password"
                           class="w-full text-xs px-3 py-2.5 border border-gray-300 rounded-xl focus:ring-1 focus:ring-red-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">
                        2. Type <span class="font-mono text-red-600">RESET LEDGERS</span> to Confirm *
                    </label>
                    <input type="text"
                           name="confirmation_text"
                           required
                           placeholder="RESET LEDGERS"
                           class="w-full text-xs px-3 py-2.5 border border-red-300 bg-red-50/20 rounded-xl font-mono uppercase focus:ring-1 focus:ring-red-500">
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-sm transition uppercase tracking-wider">
                    🧹 Execute Atomic Test-to-Live Reset
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

