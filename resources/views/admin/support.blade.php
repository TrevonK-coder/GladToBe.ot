@extends('layouts.app')

@section('title', 'GTB Admin | Support')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Support Operations',
        'subtitle' => 'Track all tickets across vendors and update statuses centrally.',
        'active' => 'support',
    ])

    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        @foreach (['open', 'pending', 'resolved'] as $status)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-[#8B807B]">{{ $status }}</p>
                <p class="mt-1 text-xl font-bold text-[#D4C7BB]">{{ number_format((int) ($statusCounts[$status] ?? 0)) }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.support.index') }}" class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-3">
        <div class="grid gap-2 md:grid-cols-2">
            <select name="status" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2]">
                <option value="all" @selected($filters['status'] === 'all')>All statuses</option>
                @foreach (['open', 'pending', 'resolved'] as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="source" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2]">
                <option value="all" @selected($filters['source'] === 'all')>All sources</option>
                @foreach (['general', 'order', 'withdrawal'] as $source)
                    <option value="{{ $source }}" @selected($filters['source'] === $source)>{{ ucfirst($source) }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="space-y-4">
        @forelse ($tickets as $ticket)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-[#E3DAD2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Vendor: {{ optional($ticket->vendor)->vendor_store_name ?: optional($ticket->vendor)->name ?: 'N/A' }} · Source: {{ ucfirst($ticket->source) }} @if($ticket->entity_id)· Ref {{ $ticket->entity_id }}@endif</p>
                        @if ($ticket->actor)
                            <p class="mt-1 text-[11px] text-[#9FC9A6]">Actor: {{ $ticket->actor->name }} ({{ $ticket->actor->role }})</p>
                        @endif
                    </div>
                    <form action="{{ route('admin.support.status.update', ['ticket' => $ticket->id]) }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        <select name="status" onchange="this.form.submit()" class="h-8 rounded-md border border-[#312531] bg-[#0f0f0f] px-2 text-[11px] text-[#C4B9B0]">
                            @foreach (['open', 'pending', 'resolved'] as $status)
                                <option value="{{ $status }}" @selected($ticket->status === $status)>{{ strtoupper($status) }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <p class="mt-2 text-sm text-[#BAAFA5]">{{ $ticket->message }}</p>

                @if ($ticket->replies->count() > 0)
                    <div class="mt-3 space-y-2">
                        @foreach ($ticket->replies->take(3) as $reply)
                            <div class="rounded-md border border-[#281F28] bg-[#111111] p-2">
                                <p class="text-[11px] text-[#7E7570]">{{ optional($reply->sender)->name ?: 'Support' }} · {{ optional($reply->created_at)->diffForHumans() }}</p>
                                <p class="mt-1 text-xs text-[#BAAFA5]">{{ $reply->message }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-6 text-center text-sm text-[#A89C91]">No support tickets found.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $tickets->links() }}</div>
</section>
@endsection
