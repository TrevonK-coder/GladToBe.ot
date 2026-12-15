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
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Commission Policy</h2>
            <form action="{{ route('superadmin.commission.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Mode</label>
                    <select name="commission_mode" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <option value="per_sale" @selected($commissionMode === 'per_sale')>Per sale (%)</option>
                        <option value="monthly" @selected($commissionMode === 'monthly')>Monthly flat fee (Ksh)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Value</label>
                    <input type="number" step="0.01" min="0" name="commission_value" value="{{ $commissionValue }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save commission settings</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Notifications Policy</h2>
            <form action="{{ route('superadmin.notifications.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Support Status Notification Throttle (minutes)</label>
                    <input type="number" min="1" max="1440" name="support_status_notify_throttle_minutes" value="{{ $supportStatusNotifyThrottleMinutes }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">Suppresses duplicate ticket status notifications to customers during this window.</p>
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save notification settings</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Email SMTP Settings</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Used for newsletter campaigns and system test emails.</p>

            <form action="{{ route('superadmin.mail-settings.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">SMTP Host</label>
                        <input name="smtp_host" required value="{{ old('smtp_host', $smtpHost) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">SMTP Port</label>
                        <input type="number" min="1" max="65535" name="smtp_port" required value="{{ old('smtp_port', $smtpPort) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Encryption</label>
                        <select name="smtp_encryption" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                            @php $currentEncryption = old('smtp_encryption', $smtpEncryption); @endphp
                            <option value="none" @selected($currentEncryption === 'none')>None</option>
                            <option value="tls" @selected($currentEncryption === 'tls')>TLS</option>
                            <option value="ssl" @selected($currentEncryption === 'ssl')>SSL</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">SMTP Username</label>
                        <input name="smtp_username" value="{{ old('smtp_username', $smtpUsername) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">SMTP Password</label>
                    <input type="password" name="smtp_password" value="{{ old('smtp_password', $smtpPassword) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]" autocomplete="new-password">
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">From Address</label>
                        <input type="email" name="smtp_from_address" required value="{{ old('smtp_from_address', $smtpFromAddress) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">From Name</label>
                        <input name="smtp_from_name" value="{{ old('smtp_from_name', $smtpFromName) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                </div>

                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save SMTP settings</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">SMTP Test</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Send a test email to confirm your SMTP credentials are valid.</p>

            <form action="{{ route('superadmin.mail-settings.test') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Test Recipient Email</label>
                    <input type="email" name="test_email" required value="{{ old('test_email') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]" placeholder="you@example.com">
                </div>
                <button class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-5 py-2 text-sm text-[#CEC0B3]">Send test email</button>
            </form>

            <div class="mt-5 rounded-lg border border-[#281F28] bg-[#111111] p-3 text-sm text-[#A89C91]">
                <p><span class="text-[#8B807B]">Last tested:</span> {{ $smtpLastTestedAt ? \Carbon\Carbon::parse($smtpLastTestedAt)->format('d M Y H:i') : '-' }}</p>
                <p class="mt-1"><span class="text-[#8B807B]">Tested by:</span> {{ $smtpLastTestedBy ?: '-' }}</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Governance Snapshot</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Current Terms Version</p>
                <p class="mt-1 text-sm text-[#CFC1B4]">{{ $currentTermsVersion }}</p>
            </div>
            <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Notification Throttle</p>
                <p class="mt-1 text-sm text-[#CFC1B4]">{{ $supportStatusNotifyThrottleMinutes }} minutes</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Auth & Social Login Settings</h2>
        <p class="mt-2 text-sm text-[#A89C91]">Google and Twitter login/signup credentials are configured under Payment Methods in the Login Automation section.</p>
        <a href="{{ route('superadmin.payment-methods.index') }}#login-automation" class="mt-4 inline-flex rounded-lg border border-[#312531] bg-[#111111] px-4 py-2 text-sm text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Open Login Automation Settings</a>
    </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Pickup Locations & City Fees</h2>
            <p class="mt-2 text-sm text-[#A89C91]">Manage city-based shipping fees and pickup locations for the marketplace. Configure which cities are eligible for pickup and set custom shipping rates.</p>
            <a href="{{ route('superadmin.pickup-locations.index') }}" class="mt-4 inline-flex rounded-lg border border-[#312531] bg-[#111111] px-4 py-2 text-sm text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Open Pickup Locations & City Fees</a>
        </div>
</section>
@endsection
