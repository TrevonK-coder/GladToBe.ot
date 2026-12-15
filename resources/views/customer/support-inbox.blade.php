@extends('layouts.app')

@section('title', 'GTB Customer | Support Inbox')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">Support Inbox</h1>
            <p class="mt-1 text-sm text-[#A89C91]">Track ticket status and conversation replies.</p>
        </div>
        <a href="{{ route('customer.orders') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Orders</a>
    </div>

    <div class="space-y-4">
        @forelse ($tickets as $ticket)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-[#E2D9D2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                        <p class="mt-1 text-xs text-[#A89C91]">{{ ucfirst($ticket->source) }} @if($ticket->entity_id)· Ref {{ $ticket->entity_id }}@endif · Vendor: {{ optional($ticket->vendor)->vendor_store_name ?: optional($ticket->vendor)->name ?: 'Vendor' }}</p>
                    </div>
                    <span class="rounded-full border border-[#281F28] bg-[#120E12] px-2 py-0.5 text-[11px] uppercase text-[#C4B9B0]">{{ $ticket->status }}</span>
                </div>

                <div class="mt-3 space-y-2">
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-[11px] text-[#7E7570]">You · {{ optional($ticket->created_at)->diffForHumans() }}</p>
                        <p class="mt-1 text-sm text-[#BAAFA5]">{{ $ticket->message }}</p>
                    </div>
                    @foreach ($ticket->replies as $reply)
                        <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                            <p class="text-[11px] text-[#7E7570]">{{ optional($reply->sender)->name ?: 'Support' }} · {{ optional($reply->created_at)->diffForHumans() }}</p>
                            <p class="mt-1 text-sm text-[#BAAFA5]">{{ $reply->message }}</p>
                        </div>
                    @endforeach
                </div>

                <form action="{{ route('customer.support.reply', ['ticket' => $ticket->id]) }}" method="POST" class="mt-3">
                    @csrf
                    <div class="flex gap-2">
                        <input name="message" required placeholder="Write a reply..." class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <button class="lux-btn-primary rounded-lg px-4 py-2 text-xs">Reply</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-8 text-center text-sm text-[#A89C91]">No support tickets yet.</div>
        @endforelse
    </div>
</section>
@endsection
