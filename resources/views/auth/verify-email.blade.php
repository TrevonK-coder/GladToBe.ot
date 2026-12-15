@extends('layouts.app')

@section('title', 'GTB Marketplace | Verify Email')

@section('content')
<section class="mx-auto w-[95%] max-w-md py-16">
    <div class="rounded-2xl border border-[#281F28] bg-[#101010] p-6 md:p-8">
        <h1 class="text-2xl font-bold text-white">Verify your email</h1>
        <p class="mt-2 text-sm text-[#ACA197]">We sent a verification link to your email. Click it to activate your customer panel.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('verification.send') }}" method="POST" class="mt-6">
            @csrf
            <button type="submit" class="lux-btn-primary w-full rounded-lg py-2.5 text-sm">Resend Verification Email</button>
        </form>

        <form action="{{ route('logout') }}" method="POST" class="mt-3">
            @csrf
            <button type="submit" class="lux-btn-secondary w-full rounded-lg py-2.5 text-sm">Logout</button>
        </form>
    </div>
</section>
@endsection
