@extends('layouts.app')

@section('title', 'GTB Superadmin | Global Settings')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'Global Settings',
        'subtitle' => 'Configure platform-wide economics, notifications, and governance defaults.',
        'active' => 'settings',
    ])

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Commission Policy</h2>
            <form action="{{ route('superadmin.commission.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Mode</label>
                    <select name="commission_mode" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        <option value="per_sale" @selected($commissionMode === 'per_sale')>Per sale (%)</option>
                        <option value="monthly" @selected($commissionMode === 'monthly')>Monthly flat fee (Ksh)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Value</label>
                    <input type="number" step="0.01" min="0" name="commission_value" value="{{ $commissionValue }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save commission settings</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Notifications Policy</h2>
            <form action="{{ route('superadmin.notifications.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Support Status Notification Throttle (minutes)</label>
                    <input type="number" min="1" max="1440" name="support_status_notify_throttle_minutes" value="{{ $supportStatusNotifyThrottleMinutes }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    <p class="mt-1 text-xs text-[#9f8f67]">Suppresses duplicate ticket status notifications to customers during this window.</p>
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save notification settings</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Email SMTP Settings</h2>
            <p class="mt-1 text-sm text-[#BCA97D]">Used for newsletter campaigns and system test emails.</p>

            <form action="{{ route('superadmin.mail-settings.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">SMTP Host</label>
                        <input name="smtp_host" required value="{{ old('smtp_host', $smtpHost) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">SMTP Port</label>
                        <input type="number" min="1" max="65535" name="smtp_port" required value="{{ old('smtp_port', $smtpPort) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Encryption</label>
                        <select name="smtp_encryption" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                            @php $currentEncryption = old('smtp_encryption', $smtpEncryption); @endphp
                            <option value="none" @selected($currentEncryption === 'none')>None</option>
                            <option value="tls" @selected($currentEncryption === 'tls')>TLS</option>
                            <option value="ssl" @selected($currentEncryption === 'ssl')>SSL</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">SMTP Username</label>
                        <input name="smtp_username" value="{{ old('smtp_username', $smtpUsername) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">SMTP Password</label>
                    <input type="password" name="smtp_password" value="{{ old('smtp_password', $smtpPassword) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]" autocomplete="new-password">
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">From Address</label>
                        <input type="email" name="smtp_from_address" required value="{{ old('smtp_from_address', $smtpFromAddress) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">From Name</label>
                        <input name="smtp_from_name" value="{{ old('smtp_from_name', $smtpFromName) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                </div>

                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save SMTP settings</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">SMTP Test</h2>
            <p class="mt-1 text-sm text-[#BCA97D]">Send a test email to confirm your SMTP credentials are valid.</p>

            <form action="{{ route('superadmin.mail-settings.test') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Test Recipient Email</label>
                    <input type="email" name="test_email" required value="{{ old('test_email') }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]" placeholder="you@example.com">
                </div>
                <button class="rounded-lg border border-[#D4AF37]/40 bg-[#1a150d] px-5 py-2 text-sm text-[#EFD792]">Send test email</button>
            </form>

            <div class="mt-5 rounded-lg border border-[#2f2618] bg-[#111111] p-3 text-sm text-[#BCA97D]">
                <p><span class="text-[#9f8f67]">Last tested:</span> {{ $smtpLastTestedAt ? \Carbon\Carbon::parse($smtpLastTestedAt)->format('d M Y H:i') : '-' }}</p>
                <p class="mt-1"><span class="text-[#9f8f67]">Tested by:</span> {{ $smtpLastTestedBy ?: '-' }}</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#F4E8C0]">Governance Snapshot</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Current Terms Version</p>
                <p class="mt-1 text-sm text-[#E8D39B]">{{ $currentTermsVersion }}</p>
            </div>
            <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Notification Throttle</p>
                <p class="mt-1 text-sm text-[#E8D39B]">{{ $supportStatusNotifyThrottleMinutes }} minutes</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#F4E8C0]">Auth & Social Login Settings</h2>
        <p class="mt-2 text-sm text-[#BCA97D]">Google and Twitter login/signup credentials are configured under Payment Methods in the Login Automation section.</p>
        <a href="{{ route('superadmin.payment-methods.index') }}#login-automation" class="mt-4 inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-2 text-sm text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Open Login Automation Settings</a>
    </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Pickup Locations & City Fees</h2>
            <p class="mt-2 text-sm text-[#BCA97D]">Manage city-based shipping fees and pickup locations for the marketplace. Configure which cities are eligible for pickup and set custom shipping rates.</p>
            <a href="{{ route('superadmin.pickup-locations.index') }}" class="mt-4 inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-2 text-sm text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Open Pickup Locations & City Fees</a>
        </div>
</section>
@endsection
