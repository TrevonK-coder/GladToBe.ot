@extends('layouts.app')

@section('title', 'GTB Admin | Insights')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Platform Insights',
        'subtitle' => 'High-level operational metrics, top vendors, and recent activity.',
        'active' => 'insights',
    ])

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Vendors</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['vendors']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Customers</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['customers']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Orders</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['orders']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Revenue</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($kpis['revenue']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Open Tickets</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['open_tickets']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Pending Withdrawals</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['pending_withdrawals']) }}</p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Top Vendors by Revenue</h2>
            <div class="mt-4 space-y-3">
                @forelse ($topVendors as $vendor)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#E3DAD2]">{{ $vendor->vendor_store_name ?: $vendor->name }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Orders: {{ number_format((int) $vendor->vendor_orders_count) }} · Units: {{ number_format((int) ($vendor->units_sold ?? 0)) }}</p>
                        <p class="mt-1 text-xs text-[#CFC1B4]">Revenue: Ksh {{ number_format((int) ($vendor->revenue_total ?? 0)) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No vendor data yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Vendor Activity</h2>
            <div class="mt-4 space-y-3 max-h-[520px] overflow-y-auto pr-1">
                @forelse ($recentActivities as $activity)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-xs text-[#CFC1B4]">{{ $activity->action }}</p>
                        <p class="mt-1 text-sm text-[#BAAFA5]">{{ $activity->description }}</p>
                        <p class="mt-1 text-[11px] text-[#7E7570]">Vendor: {{ optional($activity->vendor)->vendor_store_name ?: optional($activity->vendor)->name ?: 'N/A' }} · Actor: {{ optional($activity->actor)->name ?: 'System' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No activity logs yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection
