@extends('layouts.app')

@section('title', 'GTB Marketplace | Reset Password')

@section('content')
<section class="mx-auto w-[95%] max-w-md py-16">
    <div class="rounded-2xl border border-[#281F28] bg-[#101010] p-6 md:p-8">
        <h1 class="text-2xl font-bold text-white">Reset password</h1>
        <p class="mt-2 text-sm text-[#ACA197]">Enter your new password below.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4" x-data="{ showPassword: false }">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Email</label>
                <input name="email" type="email" required value="{{ old('email', $email) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">New Password</label>
                <input name="password" :type="showPassword ? 'text' : 'password'" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Confirm Password</label>
                <input name="password_confirmation" :type="showPassword ? 'text' : 'password'" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>

            <label class="flex items-center gap-2 text-sm text-[#ACA197]">
                <input type="checkbox" @change="showPassword = !showPassword" class="accent-[#E74F98]">
                Show password fields
            </label>

            <button type="submit" class="lux-btn-primary w-full rounded-lg py-2.5 text-sm">Reset Password</button>
        </form>
    </div>
</section>
@endsection
