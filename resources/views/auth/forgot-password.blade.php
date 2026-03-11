@extends('layouts.app')

@section('title', 'GTB Marketplace | Forgot Password')

@section('content')
<section class="mx-auto w-[95%] max-w-md py-16">
    <div class="rounded-2xl border border-[#2f2618] bg-[#101010] p-6 md:p-8">
        <h1 class="text-2xl font-bold text-white">Forgot password</h1>
        <p class="mt-2 text-sm text-[#BFAE84]">Enter your account email and we will send you a password reset link.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Email</label>
                <input name="email" type="email" required value="{{ old('email') }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
            </div>

            <button type="submit" class="lux-btn-primary w-full rounded-lg py-2.5 text-sm">Send Reset Link</button>
        </form>

        <p class="mt-4 text-center text-sm text-[#BFAE84]"><a href="{{ route('login') }}" class="text-[#E8D39B] hover:text-[#F3E2B6]">Back to sign in</a></p>
    </div>
</section>
@endsection
