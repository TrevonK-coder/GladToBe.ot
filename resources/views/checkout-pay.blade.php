@extends('layouts.app')

@section('title', 'Pay with M-Pesa | Glad To Be')
@section('meta_robots', 'noindex,nofollow')

@section('content')
<section class="mx-auto w-[92%] max-w-xl pt-8 pb-16" x-data="{ copied: null, copy(text, key) { navigator.clipboard?.writeText(text); this.copied = key; setTimeout(() => this.copied = null, 1800); } }">
    <p class="kicker">Almost done</p>
    <h1 class="poster mt-2 text-5xl text-[#F5F1EA] md:text-6xl">Pay with <span class="text-[#EA61A3]">M-Pesa</span></h1>

    @if (session('success'))
        <div class="mt-5 rounded-2xl border border-[#EA61A3]/40 bg-[#EA61A3]/10 px-4 py-3 text-sm text-[#F5D6E6]">{{ session('success') }}</div>
    @endif

    <div class="mt-6 rounded-3xl border border-[#281F28] bg-[#101010] p-5 md:p-6">
        <div class="flex items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#8B807B]">Amount</p>
                <p class="poster mt-1 text-5xl text-[#F5F1EA]">Ksh {{ number_format($total) }}</p>
            </div>
            <button type="button" @click="copy('{{ $total }}', 'amount')" class="h-10 rounded-full border border-[#3A2C39] px-4 text-xs font-bold text-[#F5F1EA] transition hover:border-[#EA61A3]" x-text="copied === 'amount' ? 'Copied' : 'Copy amount'">Copy amount</button>
        </div>

        <div class="mt-5 flex items-end justify-between gap-3 border-t border-[#281F28] pt-5">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#8B807B]">Send money to</p>
                <p class="poster mt-1 text-4xl tracking-wide text-[#EA61A3]">{{ $numberDisplay }}</p>
            </div>
            <button type="button" @click="copy('{{ $number }}', 'number')" class="h-10 rounded-full bg-[#EA61A3] px-4 text-xs font-bold text-[#0B0A0C] transition hover:bg-[#E74F98]" x-text="copied === 'number' ? 'Copied' : 'Copy number'">Copy number</button>
        </div>

        <p class="mt-4 text-xs text-[#8B807B]">Order {{ $reference }}@if ($orders->count() > 1) and {{ $orders->count() - 1 }} more @endif</p>
    </div>

    <ol class="mt-6 space-y-3 text-[15px] text-[#D4C7BB]">
        <li class="flex gap-3"><span class="poster text-2xl leading-none text-[#EA61A3]">1</span><span>Open M-Pesa on your phone and pick <strong class="text-[#F5F1EA]">Send Money</strong>.</span></li>
        <li class="flex gap-3"><span class="poster text-2xl leading-none text-[#EA61A3]">2</span><span>Send <strong class="text-[#F5F1EA]">Ksh {{ number_format($total) }}</strong> to <strong class="text-[#F5F1EA]">{{ $numberDisplay }}</strong>.</span></li>
        <li class="flex gap-3"><span class="poster text-2xl leading-none text-[#EA61A3]">3</span><span>Paste the code from your M-Pesa SMS below so we can match your payment.</span></li>
    </ol>

    <a href="tel:*334%23" class="mt-5 inline-flex h-12 w-full items-center justify-center rounded-full border-2 border-[#EA61A3] text-sm font-bold text-[#EA61A3] transition hover:bg-[#EA61A3] hover:text-[#0B0A0C] md:hidden">Open M-Pesa menu (*334#)</a>

    <div class="mt-6 rounded-3xl bg-[#EA61A3] p-5 text-[#0B0A0C] md:p-6">
        @if ($submittedCode)
            <p class="text-[11px] font-extrabold uppercase tracking-[0.2em]">Code received</p>
            <p class="poster mt-1 text-4xl">{{ $submittedCode }}</p>
            <p class="mt-2 text-sm font-medium">We'll check it and confirm your order. Sent the wrong code? Enter the right one below.</p>
        @else
            <p class="text-[11px] font-extrabold uppercase tracking-[0.2em]">After you pay</p>
            <p class="poster mt-1 text-3xl">Your M-Pesa code</p>
        @endif

        <form method="POST" action="{{ route('checkout.pay.submit', array_filter(['order' => $orderQuery])) }}" class="mt-4 flex gap-2">
            @csrf
            <input name="mpesa_code" value="{{ old('mpesa_code') }}" required maxlength="14" autocomplete="off" autocapitalize="characters" placeholder="e.g. SLK4ABC123"
                class="h-12 min-w-0 flex-1 rounded-full border-2 border-[#0B0A0C] bg-white/90 px-5 text-[15px] font-bold uppercase tracking-wider text-[#0B0A0C] placeholder:font-medium placeholder:normal-case placeholder:tracking-normal placeholder:text-black/40 focus:outline-none">
            <button type="submit" class="h-12 shrink-0 rounded-full bg-[#0B0A0C] px-6 text-sm font-bold text-[#F5F1EA] transition hover:bg-black">Send</button>
        </form>
        @error('mpesa_code') <p class="mt-2 text-sm font-bold">{{ $message }}</p> @enderror
    </div>

    <p class="mt-6 text-center text-sm text-[#8B807B]">
        @auth
            You can come back to this page any time from <a href="{{ route('customer.orders.index') }}" class="text-[#EA61A3] underline underline-offset-4">your orders</a>.
        @else
            Keep this page open until you've sent your code.
        @endauth
    </p>
</section>
@endsection
