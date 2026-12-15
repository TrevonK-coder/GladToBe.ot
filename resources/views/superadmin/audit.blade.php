@extends('layouts.app')

@section('title', 'GTB Superadmin | Audit Center')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'Audit Center',
        'subtitle' => 'Review platform operations across activity logs, support, and withdrawals.',
        'active' => 'audit',
    ])

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Support Tickets</h2>
            <div class="mt-4 space-y-2 max-h-[420px] overflow-y-auto pr-1">
                @forelse ($recentSupportTickets as $ticket)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-sm text-[#E3DAD2]">#{{ $ticket->id }} · {{ $ticket->subject }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Vendor: {{ optional($ticket->vendor)->vendor_store_name ?: optional($ticket->vendor)->name ?: 'N/A' }} · Status: {{ strtoupper($ticket->status) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No support tickets yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Withdrawals</h2>
            <div class="mt-4 space-y-2 max-h-[420px] overflow-y-auto pr-1">
                @forelse ($recentWithdrawals as $withdrawal)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-sm text-[#E3DAD2]">{{ optional($withdrawal->user)->vendor_store_name ?: optional($withdrawal->user)->name ?: 'Vendor' }} · Ksh {{ number_format($withdrawal->amount) }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Status: {{ strtoupper($withdrawal->status) }} @if($withdrawal->processed_at)· {{ $withdrawal->processed_at->format('d M Y H:i') }}@endif</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No withdrawals yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Vendor Activity Log</h2>
        <div class="mt-4 space-y-2">
            @forelse ($activities as $activity)
                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <p class="text-xs text-[#CFC1B4]">{{ $activity->action }}</p>
                    <p class="mt-1 text-sm text-[#BAAFA5]">{{ $activity->description }}</p>
                    <p class="mt-1 text-[11px] text-[#7E7570]">Vendor: {{ optional($activity->vendor)->vendor_store_name ?: optional($activity->vendor)->name ?: 'N/A' }} · Actor: {{ optional($activity->actor)->name ?: 'System' }}</p>
                </div>
            @empty
                <p class="text-sm text-[#A89C91]">No activity logs found.</p>
            @endforelse
        </div>

        <div class="mt-4">{{ $activities->links() }}</div>
    </div>
</section>
@endsection
