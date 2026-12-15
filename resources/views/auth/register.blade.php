@extends('layouts.app')

@section('title', 'GTB Marketplace | Create Account')

@section('content')
<section class="mx-auto w-[95%] max-w-md py-16">
    <div class="rounded-2xl border border-[#281F28] bg-[#101010] p-6 md:p-8">
        <h1 class="text-2xl font-bold text-white">Create customer account</h1>
        <p class="mt-2 text-sm text-[#ACA197]">Join GTB to track your orders and manage checkout details.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" class="mt-6 space-y-4" x-data="{ showPassword: false }">
            @csrf

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Full Name</label>
                <input name="name" required value="{{ old('name') }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Email</label>
                <input name="email" type="email" required value="{{ old('email') }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Password</label>
                <div class="relative">
                    <input name="password" :type="showPassword ? 'text' : 'password'" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 pr-11 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center text-[#BAAFA5] transition hover:text-[#CFC1B4]" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                        <svg x-show="!showPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12S5.25 5.25 12 5.25 21.75 12 21.75 12 18.75 18.75 12 18.75 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3 21 21m-3.116-3.117A9.989 9.989 0 0 1 12 19.5C5.25 19.5 2.25 12 2.25 12a19.772 19.772 0 0 1 5.058-6.618M9.88 9.88A3 3 0 0 0 14.12 14.12"/></svg>
                    </button>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Confirm Password</label>
                <input name="password_confirmation" :type="showPassword ? 'text' : 'password'" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] focus:border-[#E74F98]/55 focus:outline-none">
            </div>

            <label class="flex items-start gap-2 rounded-lg border border-[#281F28] bg-[#0d0d0d] px-3 py-2 text-xs text-[#BAAFA5]">
                <input type="checkbox" name="terms_consent" value="1" @checked(old('terms_consent')) class="mt-0.5 accent-[#E74F98]">
                <span>
                    I agree to the
                    <a href="{{ route('legal.terms') }}" target="_blank" class="text-[#CFC1B4] underline">Terms of Service</a>
                    and
                    <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#CFC1B4] underline">Privacy Policy</a>,
                    and consent to processing account/order data for service delivery.
                </span>
            </label>
            @error('terms_consent')
                <p class="-mt-2 text-xs text-[#F2B9B9]">{{ $message }}</p>
            @enderror

            <button type="submit" class="lux-btn-primary w-full rounded-lg py-2.5 text-sm">Create Account</button>
        </form>

        <p class="mt-4 text-center text-sm text-[#ACA197]">Already have an account? <a href="{{ route('login') }}" class="text-[#CFC1B4] hover:text-[#DED4CB]">Sign in</a></p>

        @if (!empty($socialProviders) && count($socialProviders) > 0)
            <div class="mt-5">
                <p class="mb-2 text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Or create account with</p>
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
