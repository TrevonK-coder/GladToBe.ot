@extends('layouts.app')

@section('title', 'GTB Customer | Report Order Issue')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">Report Order Issue</h1>
            <p class="mt-1 text-sm text-[#A89C91]">Order {{ $order->order_number }} · {{ optional($order->product)->name ?: 'Product' }}</p>
        </div>
        <a href="{{ route('customer.orders.show', ['order' => $order->id]) }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Order</a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Ticket Details</h2>
            <p class="mt-1 text-sm text-[#A89C91]">This form is prelinked to the selected order.</p>

            <form action="{{ route('customer.support.store', ['order' => $order->id]) }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Source</label>
                    <input value="Order #{{ $order->id }}" disabled class="h-10 w-full rounded-lg border border-[#312531] bg-[#191919] px-3 text-sm text-[#958A85]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Subject</label>
                    <input name="subject" required value="{{ old('subject', 'Issue with order ' . $order->order_number) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Message</label>
                    <textarea name="message" required rows="6" class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]" placeholder="Describe the issue (damaged item, wrong product, delivery issue, refund request, etc.)">{{ old('message') }}</textarea>
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Submit Issue</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Previous Tickets for This Order</h2>
            <div class="mt-4 space-y-3">
                @forelse ($tickets as $ticket)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#E3DAD2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                            <span class="rounded-full border border-[#281F28] bg-[#120E12] px-2 py-0.5 text-[11px] uppercase text-[#C4B9B0]">{{ $ticket->status }}</span>
                        </div>
                        <p class="mt-2 text-sm text-[#BAAFA5]">{{ $ticket->message }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No previous issue reports for this order.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection
