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
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Queue Connection</p>
            <p class="mt-1 text-xl font-bold text-[#D4C7BB]">{{ strtoupper($queueConnection) }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Queued Jobs</p>
            <p class="mt-1 text-xl font-bold text-[#D4C7BB]">{{ is_null($queuedJobsCount) ? 'N/A' : number_format($queuedJobsCount) }}</p>
            <p class="mt-1 text-[11px] text-[#8B807B]">{{ $hasJobsTable ? 'jobs table detected' : 'jobs table not found' }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Failed Jobs</p>
            <p class="mt-1 text-xl font-bold text-[#D4C7BB]">{{ is_null($failedJobsCount) ? 'N/A' : number_format($failedJobsCount) }}</p>
            <p class="mt-1 text-[11px] text-[#8B807B]">{{ $hasFailedJobsTable ? 'failed_jobs table detected' : 'failed_jobs table not found' }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Unresolved Tickets</p>
            <p class="mt-1 text-xl font-bold text-[#D4C7BB]">{{ number_format($unresolvedTickets->count()) }}</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Low-Stock Vendor Products (≤ 5)</h2>
            <div class="mt-4 space-y-2 max-h-[430px] overflow-y-auto pr-1">
                @forelse ($lowStockProducts as $product)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#E3DAD2]">{{ $product->name }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Vendor: {{ optional($product->user)->vendor_store_name ?: optional($product->user)->name ?: 'Vendor' }}</p>
                        <p class="mt-1 text-xs text-[#CFC1B4]">Stock: {{ (int) $product->stock }} · Price: Ksh {{ number_format((int) $product->price) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No low-stock active products right now.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Unresolved Support Tickets</h2>
            <div class="mt-4 space-y-2 max-h-[430px] overflow-y-auto pr-1">
                @forelse ($unresolvedTickets as $ticket)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#E3DAD2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Status: {{ strtoupper($ticket->status) }} · Source: {{ strtoupper($ticket->source) }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Vendor: {{ optional($ticket->vendor)->vendor_store_name ?: optional($ticket->vendor)->name ?: 'N/A' }}</p>
                        @if ($ticket->actor)
                            <p class="mt-1 text-xs text-[#9FC9A6]">Actor: {{ $ticket->actor->name }} ({{ $ticket->actor->role }})</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No unresolved tickets right now.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Failed Jobs</h2>
        @if (! $hasFailedJobsTable)
            <p class="mt-2 text-sm text-[#A89C91]">The failed jobs table is not available. Run queue failed-jobs migration if needed.</p>
        @elseif ($recentFailedJobs->isEmpty())
            <p class="mt-2 text-sm text-[#A89C91]">No failed jobs recorded.</p>
        @else
            <div class="mt-4 space-y-2">
                @foreach ($recentFailedJobs as $failed)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-xs text-[#CFC1B4]">#{{ $failed->id }} · {{ (string) ($failed->uuid ?? 'n/a') }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Connection: {{ $failed->connection }} · Queue: {{ $failed->queue }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">{{ \Illuminate\Support\Str::limit((string) $failed->exception, 220) }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
