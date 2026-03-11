@extends('layouts.app')

@section('title', 'GTB Superadmin | Platform Health')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'Platform Health',
        'subtitle' => 'Monitor queue state, failures, inventory risk, and unresolved support load.',
        'active' => 'health',
    ])

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Queue Connection</p>
            <p class="mt-1 text-xl font-bold text-[#F3DE9C]">{{ strtoupper($queueConnection) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Queued Jobs</p>
            <p class="mt-1 text-xl font-bold text-[#F3DE9C]">{{ is_null($queuedJobsCount) ? 'N/A' : number_format($queuedJobsCount) }}</p>
            <p class="mt-1 text-[11px] text-[#9f8f67]">{{ $hasJobsTable ? 'jobs table detected' : 'jobs table not found' }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Failed Jobs</p>
            <p class="mt-1 text-xl font-bold text-[#F3DE9C]">{{ is_null($failedJobsCount) ? 'N/A' : number_format($failedJobsCount) }}</p>
            <p class="mt-1 text-[11px] text-[#9f8f67]">{{ $hasFailedJobsTable ? 'failed_jobs table detected' : 'failed_jobs table not found' }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Unresolved Tickets</p>
            <p class="mt-1 text-xl font-bold text-[#F3DE9C]">{{ number_format($unresolvedTickets->count()) }}</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Low-Stock Vendor Products (≤ 5)</h2>
            <div class="mt-4 space-y-2 max-h-[430px] overflow-y-auto pr-1">
                @forelse ($lowStockProducts as $product)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#F3E8C2]">{{ $product->name }}</p>
                        <p class="mt-1 text-xs text-[#B8A679]">Vendor: {{ optional($product->user)->vendor_store_name ?: optional($product->user)->name ?: 'Vendor' }}</p>
                        <p class="mt-1 text-xs text-[#E8D39B]">Stock: {{ (int) $product->stock }} · Price: Ksh {{ number_format((int) $product->price) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No low-stock active products right now.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Unresolved Support Tickets</h2>
            <div class="mt-4 space-y-2 max-h-[430px] overflow-y-auto pr-1">
                @forelse ($unresolvedTickets as $ticket)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#F3E8C2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                        <p class="mt-1 text-xs text-[#B8A679]">Status: {{ strtoupper($ticket->status) }} · Source: {{ strtoupper($ticket->source) }}</p>
                        <p class="mt-1 text-xs text-[#B8A679]">Vendor: {{ optional($ticket->vendor)->vendor_store_name ?: optional($ticket->vendor)->name ?: 'N/A' }}</p>
                        @if ($ticket->actor)
                            <p class="mt-1 text-xs text-[#9FC9A6]">Actor: {{ $ticket->actor->name }} ({{ $ticket->actor->role }})</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No unresolved tickets right now.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#F4E8C0]">Recent Failed Jobs</h2>
        @if (! $hasFailedJobsTable)
            <p class="mt-2 text-sm text-[#BCA97D]">The failed jobs table is not available. Run queue failed-jobs migration if needed.</p>
        @elseif ($recentFailedJobs->isEmpty())
            <p class="mt-2 text-sm text-[#BCA97D]">No failed jobs recorded.</p>
        @else
            <div class="mt-4 space-y-2">
                @foreach ($recentFailedJobs as $failed)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-xs text-[#E8D39B]">#{{ $failed->id }} · {{ (string) ($failed->uuid ?? 'n/a') }}</p>
                        <p class="mt-1 text-xs text-[#B8A679]">Connection: {{ $failed->connection }} · Queue: {{ $failed->queue }}</p>
                        <p class="mt-1 text-xs text-[#B8A679]">{{ \Illuminate\Support\Str::limit((string) $failed->exception, 220) }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
