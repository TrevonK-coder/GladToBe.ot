@extends('layouts.app')

@section('title', 'GTB Marketplace | Login')

@section('content')
<section class="mx-auto w-[95%] max-w-md py-16">
    <div class="rounded-2xl border border-[#281F28] bg-[#101010] p-6 md:p-8">
        <h1 class="text-2xl font-bold text-white">Sign in</h1>
        <p class="mt-2 text-sm text-[#ACA197]">Use your account credentials to access your dashboard.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" class="mt-6 space-y-4" x-data="{ showPassword: false }">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
            </div>

            <div>
                <label for="password" class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Password</label>
                <div class="relative">
                    <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 pr-11 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center text-[#BAAFA5] transition hover:text-[#CFC1B4]" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                        <svg x-show="!showPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12S5.25 5.25 12 5.25 21.75 12 21.75 12 18.75 18.75 12 18.75 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3 21 21m-3.116-3.117A9.989 9.989 0 0 1 12 19.5C5.25 19.5 2.25 12 2.25 12a19.772 19.772 0 0 1 5.058-6.618M9.88 9.88A3 3 0 0 0 14.12 14.12"/></svg>
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-[#ACA197]">
                <input type="checkbox" name="remember" class="accent-[#E74F98]">
                Remember me
            </label>

            <div class="text-right">
                <a href="{{ route('password.request') }}" class="text-xs text-[#CFC1B4] hover:text-[#DED4CB]">Forgot password?</a>
            </div>

            <button type="submit" class="lux-btn-primary w-full rounded-lg py-2.5 text-sm">Sign in</button>
        </form>

        @if (!empty($gladToBuild))
            <div class="mt-6 rounded-xl border border-[#E74F98]/35 bg-[#140d12] p-4" x-data="gtbSignIn()">
                <p class="text-xs uppercase tracking-[0.16em] text-[#E74F98]">GTB family</p>
                <p class="mt-1 text-sm text-[#CFC1B4]">In the Glad To Be group or on the Glad To Build team? Sign in with that account and your store comes with it.</p>
                <form class="mt-3 space-y-3" @submit.prevent="go">
                    <input x-model="email" type="email" required autocomplete="username" placeholder="Glad To Build email" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
                    <input x-model="password" type="password" required autocomplete="current-password" placeholder="Glad To Build password" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
                    <p x-show="error" x-text="error" x-cloak class="text-xs text-[#F2B9B9]"></p>
                    <button type="submit" :disabled="busy" class="w-full rounded-lg border border-[#E74F98]/60 py-2.5 text-sm text-white transition hover:bg-[#E74F98]/15 disabled:opacity-60" x-text="busy ? 'Signing in…' : 'Sign in with Glad To Build'"></button>
                </form>
                <form x-ref="handoff" action="{{ route('gladtobuild.login') }}" method="POST" class="hidden">
                    @csrf
                    <input type="hidden" name="access_token" x-ref="token">
                </form>
            </div>
            <script>
                function gtbSignIn() {
                    return {
                        email: '', password: '', busy: false, error: '',
                        async go() {
                            this.busy = true; this.error = '';
                            try {
                                const res = await fetch(@js(rtrim(config('services.gladtobuild.url'), '/')) + '/auth/v1/token?grant_type=password', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', apikey: @js(config('services.gladtobuild.key')) },
                                    body: JSON.stringify({ email: this.email.trim(), password: this.password })
                                });
                                const data = await res.json().catch(() => ({}));
                                if (!res.ok || !data.access_token) throw new Error(data.error_description || data.msg || 'Wrong email or password.');
                                this.$refs.token.value = data.access_token;
                                this.password = '';
                                this.$refs.handoff.submit();
                            } catch (e) {
                                this.error = e.message || 'Could not sign in. Try again.';
                                this.busy = false;
                            }
                        }
                    };
                }
            </script>
        @endif

        <p class="mt-4 text-center text-sm text-[#ACA197]">No account yet? <a href="{{ route('register') }}" class="text-[#CFC1B4] hover:text-[#DED4CB]">Sign up</a></p>

        @if (!empty($socialProviders) && count($socialProviders) > 0)
            <div class="mt-5">
                <p class="mb-2 text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Or continue with</p>
                <div class="grid gap-2">
                    @foreach ($socialProviders as $provider)
                        <a href="{{ route('social.redirect', ['provider' => $provider['key']]) }}" class="rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Continue with {{ $provider['label'] }}</a>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</section>
@endsection
