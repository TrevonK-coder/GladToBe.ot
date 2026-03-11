@extends('layouts.app')

@section('title', 'GTB Vendor | Support')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    @include('vendor.partials.nav')

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Report an Issue</h2>
            <p class="mt-1 text-sm text-[#BCA97D]">Raise disputes or support issues for orders and withdrawals.</p>

            <form action="{{ route('vendor.support.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Source</label>
                    <select name="source" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        @foreach (['general', 'order', 'withdrawal'] as $type)
                            <option value="{{ $type }}" @selected(old('source', $source) === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Order/Withdrawal ID (optional)</label>
                    <input name="entity_id" value="{{ old('entity_id', $entityId) }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Subject</label>
                    <input name="subject" required value="{{ old('subject') }}" class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Message</label>
                    <textarea name="message" required rows="5" class="w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">{{ old('message') }}</textarea>
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Submit Ticket</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">My Tickets</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('vendor.support', ['scope' => 'all']) }}" class="rounded-full border px-3 py-1 text-xs transition {{ ($scope ?? 'all') === 'all' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/40 hover:text-[#EED79A]' }}">All Tickets</a>
                <a href="{{ route('vendor.support', ['scope' => 'customer']) }}" class="rounded-full border px-3 py-1 text-xs transition {{ ($scope ?? 'all') === 'customer' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/40 hover:text-[#EED79A]' }}">Customer Tickets</a>
                <a href="{{ route('vendor.support', ['scope' => 'internal']) }}" class="rounded-full border px-3 py-1 text-xs transition {{ ($scope ?? 'all') === 'internal' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/40 hover:text-[#EED79A]' }}">My Internal Tickets</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($tickets as $ticket)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-[#F3E8C2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                                @if ($ticket->actor && $ticket->actor->role === 'customer')
                                    <span class="rounded-full border border-[#2f2618] bg-[#132017] px-2 py-0.5 text-[10px] uppercase tracking-[0.08em] text-[#8EDB9C]">From Customer</span>
                                @endif
                            </div>
                            <form action="{{ route('vendor.support.status.update', ['ticket' => $ticket->id]) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                <select name="status" class="h-8 rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-2 text-[11px] text-[#D8C79C]">
                                    @foreach (['open', 'pending', 'resolved'] as $statusOption)
                                        <option value="{{ $statusOption }}" @selected($ticket->status === $statusOption)>{{ strtoupper($statusOption) }}</option>
                                    @endforeach
                                </select>
                                <button class="text-[11px] text-[#E8D39B] hover:text-[#F3E2B6]">Update</button>
                            </form>
                        </div>
                        <p class="mt-1 text-xs text-[#B8A679]">{{ ucfirst($ticket->source) }} @if($ticket->entity_id)· Ref {{ $ticket->entity_id }}@endif</p>
                        @if ($ticket->actor && $ticket->actor->role === 'customer')
                            <p class="mt-1 text-[11px] text-[#9FC9A6]">Reported by {{ $ticket->actor->name }}</p>
                        @endif
                        <p class="mt-2 text-sm text-[#CDBB92]">{{ $ticket->message }}</p>

                        @if ($ticket->replies->count() > 0)
                            <div class="mt-3 space-y-2">
                                @foreach ($ticket->replies as $reply)
                                    <div class="rounded-md border border-[#2f2618] bg-[#0f0f0f] p-2">
                                        <p class="text-[11px] text-[#8f825f]">{{ optional($reply->sender)->name ?: 'Support' }} · {{ optional($reply->created_at)->diffForHumans() }}</p>
                                        <p class="mt-1 text-xs text-[#CDBB92]">{{ $reply->message }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('vendor.support.reply', ['ticket' => $ticket->id]) }}" method="POST" class="mt-3">
                            @csrf
                            <div class="flex gap-2">
                                <input name="message" required placeholder="Reply to this ticket..." class="h-9 w-full rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-2 text-xs text-[#F7EFD8]">
                                <button class="lux-btn-secondary rounded-md px-3 py-1 text-xs">Reply</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No tickets yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
