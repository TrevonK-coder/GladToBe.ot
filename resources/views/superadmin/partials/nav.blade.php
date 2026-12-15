@php
    $activeKey = $active ?? 'dashboard';
    $menuMap = [
        'users' => ['users', 'admins', 'roles'],
        'payments' => ['payments', 'payment-transactions', 'withdrawals'],
        'operations' => ['events', 'ticketing-logic', 'product-categories', 'analytics', 'email-campaigns', 'audit', 'health', 'house-applications'],
        'global-settings' => ['settings', 'pickup-locations', 'payment-methods'],
    ];

    $activeDock = 'operations';
    foreach ($menuMap as $dockKey => $keys) {
        if (in_array($activeKey, $keys, true)) {
            $activeDock = $dockKey;
            break;
        }
    }
@endphp

<div class="mb-24 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4" x-data="{ openDock: null, activeDock: '{{ $activeDock }}' }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Superadmin Control</p>
            <h1 class="mt-1 text-xl font-semibold text-[#E2D9D2]">{{ $title ?? 'Superadmin Panel' }}</h1>
            @if (!empty($subtitle))
                <p class="mt-1 text-sm text-[#A89C91]">{{ $subtitle }}</p>
            @endif
        </div>
        <a href="{{ route('superadmin.dashboard') }}" class="rounded-full border border-[#312531] bg-[#101010] px-4 py-1.5 text-sm text-[#B4A89E] transition hover:border-[#E74F98]/45 hover:text-[#CDBEB0]">Control Center</a>
    </div>

    <p class="mt-4 text-xs text-[#7E7570]">Use the dock below to open a section. Each section auto-closes after you pick an option.</p>

    <div
        x-show="openDock"
        x-transition
        class="fixed bottom-24 left-1/2 z-40 w-[94%] max-w-xl -translate-x-1/2 rounded-2xl border border-[#E74F98]/35 bg-[#0b0b0b]/95 p-3 shadow-[0_14px_50px_rgba(0,0,0,0.55)] backdrop-blur"
    >
        <div class="mb-2 flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#C4B9B0]" x-text="openDock ? openDock.replace('-', ' ') : ''"></p>
            <button type="button" @click="openDock = null" class="rounded-full border border-[#312531] px-2 py-1 text-[10px] uppercase tracking-[0.12em] text-[#A89C91]">Close</button>
        </div>

        <div x-show="openDock === 'users'" x-transition class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.users.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Users</a>
            <a href="{{ route('superadmin.admins.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Admins</a>
            <a href="{{ route('superadmin.roles.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Roles</a>
        </div>

        <div x-show="openDock === 'payments'" x-transition class="space-y-2">
            <div class="inline-flex rounded-full border border-[#312531] bg-[#111111] p-1">
                <a href="{{ route('superadmin.payment-transactions.index') }}" @click="openDock = null" class="rounded-full px-3 py-1 text-xs transition {{ in_array($activeKey, ['payments', 'payment-transactions'], true) ? 'bg-[#251C25] text-[#CFC1B4]' : 'text-[#BAAFA5] hover:text-[#CFC1B4]' }}">Payments</a>
                <a href="{{ route('superadmin.withdrawals.index') }}" @click="openDock = null" class="rounded-full px-3 py-1 text-xs transition {{ $activeKey === 'withdrawals' ? 'bg-[#251C25] text-[#CFC1B4]' : 'text-[#BAAFA5] hover:text-[#CFC1B4]' }}">Withdrawals</a>
            </div>
        </div>

        <div x-show="openDock === 'operations'" x-transition class="flex flex-wrap gap-2">
            <a href="{{ route('admin.events.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Events</a>
            <a href="{{ route('admin.docs.ticketing-admission-logic') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Ticketing Logic</a>
            <a href="{{ route('admin.product-categories.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Product Categories</a>
            <a href="{{ route('superadmin.analytics.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Analytics</a>
            <a href="{{ route('admin.email-campaigns.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Email Campaigns</a>
            <a href="{{ route('superadmin.audit.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Audit</a>
            <a href="{{ route('superadmin.health.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Health</a>
            <a href="{{ route('superadmin.house-applications.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">House applications</a>
        </div>

        <div x-show="openDock === 'global-settings'" x-transition class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.settings.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Global Settings</a>
            <a href="{{ route('superadmin.pickup-locations.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Pickup Locations</a>
            <a href="{{ route('superadmin.payment-methods.index') }}" @click="openDock = null" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0]">Payment Methods</a>
        </div>
    </div>

    <div class="fixed bottom-[max(env(safe-area-inset-bottom),0px)] left-1/2 z-50 w-[94%] max-w-xl -translate-x-1/2 rounded-2xl border border-[#E74F98]/35 bg-[#0b0b0b]/95 px-3 py-2 shadow-[0_18px_60px_rgba(0,0,0,0.62)] backdrop-blur">
        <div class="grid grid-cols-4 gap-1">
            <button type="button" @click="openDock = openDock === 'users' ? null : 'users'" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition" :class="activeDock === 'users' || openDock === 'users' ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#A89C91] hover:bg-[#151015]'">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 14a4 4 0 1 0-8 0m8 0a4 4 0 0 1 4 4v1H4v-1a4 4 0 0 1 4-4m8 0a5.5 5.5 0 0 0-8 0M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/></svg>
                Users
            </button>

            <button type="button" @click="openDock = openDock === 'payments' ? null : 'payments'" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition" :class="activeDock === 'payments' || openDock === 'payments' ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#A89C91] hover:bg-[#151015]'">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7.5h18M4.5 6h15A1.5 1.5 0 0 1 21 7.5v9A1.5 1.5 0 0 1 19.5 18h-15A1.5 1.5 0 0 1 3 16.5v-9A1.5 1.5 0 0 1 4.5 6Zm10.75 8.5h2.25"/></svg>
                Payments
            </button>

            <button type="button" @click="openDock = openDock === 'operations' ? null : 'operations'" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition" :class="activeDock === 'operations' || openDock === 'operations' ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#A89C91] hover:bg-[#151015]'">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7.5h16M6 5.5h12A1.5 1.5 0 0 1 19.5 7v10A1.5 1.5 0 0 1 18 18.5H6A1.5 1.5 0 0 1 4.5 17V7A1.5 1.5 0 0 1 6 5.5Zm4 4h4"/></svg>
                Ops
            </button>

            <button type="button" @click="openDock = openDock === 'global-settings' ? null : 'global-settings'" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition" :class="activeDock === 'global-settings' || openDock === 'global-settings' ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#A89C91] hover:bg-[#151015]'">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.5 4.5h3l.5 2a6.8 6.8 0 0 1 1.6.95l1.9-.8 1.5 2.6-1.5 1.3a7 7 0 0 1 0 1.9l1.5 1.3-1.5 2.6-1.9-.8a6.8 6.8 0 0 1-1.6.95l-.5 2h-3l-.5-2a6.8 6.8 0 0 1-1.6-.95l-1.9.8-1.5-2.6 1.5-1.3a7 7 0 0 1 0-1.9L4.5 9.2l1.5-2.6 1.9.8a6.8 6.8 0 0 1 1.6-.95l.5-2ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
                Settings
            </button>
        </div>
    </div>
</div>
