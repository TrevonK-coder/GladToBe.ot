@extends('layouts.app')

@section('title', 'GTB Superadmin | Payment Methods')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'Payment Methods',
        'subtitle' => 'Enable checkout methods and choose a default collection channel.',
        'active' => 'payment-methods',
    ])

    @if (session('payment_test_result'))
        @php($paymentTest = session('payment_test_result'))
        <div class="rounded-xl border p-4 {{ !empty($paymentTest['success']) ? 'border-emerald-700/40 bg-emerald-950/20' : 'border-[#B22222]/40 bg-[#1a0f0f]' }}">
            <p class="text-sm font-semibold {{ !empty($paymentTest['success']) ? 'text-emerald-300' : 'text-[#F2B9B9]' }}">
                {{ strtoupper((string) ($paymentTest['type'] ?? 'test')) }} Test: {{ (string) ($paymentTest['message'] ?? '') }}
            </p>
            @if (!empty($paymentTest['details']) && is_array($paymentTest['details']))
                <ul class="mt-2 space-y-1 text-xs text-[#A89C91]">
                    @foreach ($paymentTest['details'] as $detail)
                        <li>• {{ $detail }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
        <p class="text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Simulation Tests</p>
        <p class="mt-1 text-xs text-[#8B807B]">Run non-transaction tests for configuration and authentication only.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <div class="space-y-1">
                <form action="{{ route('superadmin.payment-methods.test') }}" method="POST">
                    @csrf
                    <input type="hidden" name="test_type" value="stk">
                    <button class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 py-2 text-xs text-[#CEC0B3]">Simulate STK Test</button>
                </form>
                @if (!empty($stkLastTestedAt))
                    <p class="text-[11px] text-[#8B807B]">Last passed: {{ \Illuminate\Support\Carbon::parse($stkLastTestedAt)->format('d M Y H:i') }} @if(!empty($stkLastTestedBy))· {{ $stkLastTestedBy }}@endif</p>
                @endif
            </div>
            <div class="space-y-1">
                <form action="{{ route('superadmin.payment-methods.test') }}" method="POST">
                    @csrf
                    <input type="hidden" name="test_type" value="b2c">
                    <button class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 py-2 text-xs text-[#CEC0B3]">Simulate B2C Test</button>
                </form>
                @if (!empty($b2cLastTestedAt))
                    <p class="text-[11px] text-[#8B807B]">Last passed: {{ \Illuminate\Support\Carbon::parse($b2cLastTestedAt)->format('d M Y H:i') }} @if(!empty($b2cLastTestedBy))· {{ $b2cLastTestedBy }}@endif</p>
                @endif
            </div>
        </div>
    </div>

    <form action="{{ route('superadmin.payment-methods.update') }}" method="POST" class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5 space-y-5">
        @csrf

        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($methods as $method)
                <label class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-[#E2D9D2]">{{ $method['label'] }}</p>
                            <p class="mt-1 text-xs text-[#A19690]">{{ $method['description'] }}</p>
                        </div>
                        <input type="checkbox" name="enabled_methods[]" value="{{ $method['key'] }}" @checked($method['enabled']) class="mt-1 h-4 w-4 rounded border-[#312531] bg-[#111111] text-[#E74F98]">
                    </div>
                </label>
            @endforeach
        </div>

        <div class="max-w-md">
            <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Default Method</label>
            <select name="default_method" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                @foreach ($methods as $method)
                    <option value="{{ $method['key'] }}" @selected($defaultMethod === $method['key'])>{{ $method['label'] }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-[#8B807B]">Default method must remain enabled.</p>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#111111] p-4 space-y-4">
            <h2 class="text-base font-semibold text-[#E2D9D2]">M-Pesa Daraja API Configuration</h2>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Environment</label>
                    <select name="mpesa_environment" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <option value="sandbox" @selected($mpesaEnvironment === 'sandbox')>Sandbox</option>
                        <option value="live" @selected($mpesaEnvironment === 'live')>Live</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Business Shortcode</label>
                    <input name="mpesa_shortcode" value="{{ old('mpesa_shortcode', $mpesaShortcode) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Consumer Key</label>
                    <input name="mpesa_consumer_key" value="{{ old('mpesa_consumer_key', $mpesaConsumerKey) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Consumer Secret</label>
                    <input name="mpesa_consumer_secret" value="{{ old('mpesa_consumer_secret', $mpesaConsumerSecret) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Passkey</label>
                    <input name="mpesa_passkey" value="{{ old('mpesa_passkey', $mpesaPasskey) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Callback URL</label>
                    <input name="mpesa_callback_url" value="{{ old('mpesa_callback_url', $mpesaCallbackUrl) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">Safaricom should POST STK callback payloads to this URL. Default: {{ $defaultCallbackUrl }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#111111] p-4 space-y-4">
            <h2 class="text-base font-semibold text-[#E2D9D2]">Withdrawal Settings (M-Pesa B2C)</h2>
            <p class="text-xs text-[#8B807B]">Use Daraja B2C credentials for vendor payouts. `Security Credential` must be the Safaricom-certificate encrypted initiator password.</p>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Environment</label>
                    <select name="b2c_environment" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <option value="sandbox" @selected($b2cEnvironment === 'sandbox')>Sandbox</option>
                        <option value="live" @selected($b2cEnvironment === 'live')>Live</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Command ID</label>
                    <select name="b2c_command_id" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <option value="BusinessPayment" @selected($b2cCommandId === 'BusinessPayment')>BusinessPayment</option>
                        <option value="SalaryPayment" @selected($b2cCommandId === 'SalaryPayment')>SalaryPayment</option>
                        <option value="PromotionPayment" @selected($b2cCommandId === 'PromotionPayment')>PromotionPayment</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Shortcode (PartyA)</label>
                    <input name="b2c_shortcode" value="{{ old('b2c_shortcode', $b2cShortcode) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Initiator Name</label>
                    <input name="b2c_initiator_name" value="{{ old('b2c_initiator_name', $b2cInitiatorName) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Consumer Key</label>
                    <input name="b2c_consumer_key" value="{{ old('b2c_consumer_key', $b2cConsumerKey) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Consumer Secret</label>
                    <input name="b2c_consumer_secret" value="{{ old('b2c_consumer_secret', $b2cConsumerSecret) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Security Credential</label>
                    <textarea name="b2c_security_credential" rows="3" class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">{{ old('b2c_security_credential', $b2cSecurityCredential) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Result URL</label>
                    <input name="b2c_result_url" value="{{ old('b2c_result_url', $b2cResultUrl) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">Default: {{ $defaultB2cResultUrl }}</p>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Timeout URL</label>
                    <input name="b2c_timeout_url" value="{{ old('b2c_timeout_url', $b2cTimeoutUrl) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">Default: {{ $defaultB2cTimeoutUrl }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#111111] p-4 space-y-3">
            <h2 class="text-base font-semibold text-[#E2D9D2]">Custom Payment Method</h2>
            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Display Name</label>
                <input name="custom_payment_label" value="{{ old('custom_payment_label', $customPaymentLabel) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>
            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">How To Pay (Description)</label>
                <textarea name="custom_payment_description" rows="4" class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">{{ old('custom_payment_description', $customPaymentDescription) }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">M-Pesa Send Money number</label>
                <input name="manual_mpesa_number" value="{{ old('manual_mpesa_number', $manualMpesaNumber ?? '') }}" inputmode="tel" placeholder="07XXXXXXXX" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                <p class="mt-1 text-xs text-[#8B807B]">When set, buyers who pick this method get a pay page after checkout with this number, the exact amount and a box for their M-Pesa code. The number is only shown to the buyer of that order, never on public pages. Check each code in M-Pesa, then mark the order paid.</p>
                @error('manual_mpesa_number') <p class="mt-1 text-xs text-[#FF8FB8]">Enter a Kenyan mobile number, like 0712345678.</p> @enderror
            </div>
        </div>

        <div id="login-automation" class="rounded-xl border border-[#281F28] bg-[#111111] p-4 space-y-4">
            <h2 class="text-base font-semibold text-[#E2D9D2]">Login Automation (Social Auth Scaffold)</h2>
            <p class="text-xs text-[#8B807B]">Enable providers and set credentials for Google and Twitter login/signup flows.</p>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-lg border border-[#281F28] bg-[#0f0f0f] p-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-[#E2D9D2]">Google</p>
                        <label class="inline-flex items-center gap-2 text-xs text-[#BAAFA5]"><input type="hidden" name="social_google_enabled" value="0"><input type="checkbox" name="social_google_enabled" value="1" @checked($googleEnabled) class="accent-[#E74F98]">Enabled</label>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Client ID</label>
                        <input name="social_google_client_id" value="{{ old('social_google_client_id', $googleClientId) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Client Secret</label>
                        <input name="social_google_client_secret" value="{{ old('social_google_client_secret', $googleClientSecret) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Redirect URI</label>
                        <input name="social_google_redirect_uri" value="{{ old('social_google_redirect_uri', $googleRedirectUri) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                </div>

                <div class="rounded-lg border border-[#281F28] bg-[#0f0f0f] p-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-[#E2D9D2]">Twitter</p>
                        <label class="inline-flex items-center gap-2 text-xs text-[#BAAFA5]"><input type="hidden" name="social_twitter_enabled" value="0"><input type="checkbox" name="social_twitter_enabled" value="1" @checked($twitterEnabled) class="accent-[#E74F98]">Enabled</label>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Client ID</label>
                        <input name="social_twitter_client_id" value="{{ old('social_twitter_client_id', $twitterClientId) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Client Secret</label>
                        <input name="social_twitter_client_secret" value="{{ old('social_twitter_client_secret', $twitterClientSecret) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Redirect URI</label>
                        <input name="social_twitter_redirect_uri" value="{{ old('social_twitter_redirect_uri', $twitterRedirectUri) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                </div>
            </div>
        </div>

        <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save payment settings</button>
    </form>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Configured Methods List</h2>
        <div class="mt-3 space-y-2">
            @foreach ($methods as $method)
                <div class="flex items-center justify-between rounded-lg border border-[#281F28] bg-[#111111] px-3 py-2 text-sm">
                    <span class="text-[#D5CBC2]">{{ $method['label'] }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $method['enabled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $method['enabled'] ? 'Enabled' : 'Disabled' }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
