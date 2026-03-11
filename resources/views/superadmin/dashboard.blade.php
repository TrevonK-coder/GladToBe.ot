@extends('layouts.app')

@section('title', 'GTB Superadmin | Dashboard')

@section('content')
@php
    $maxRevenue = max(1, collect($monthlySeries)->max('revenue'));
    $maxCommission = max(1, collect($monthlySeries)->max('commission'));
    $maxOrders = max(1, collect($monthlySeries)->max('orders'));
    $maxStatusCount = max(1, collect($statusSummary)->max('count'));
@endphp

<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'Platform Control Center',
        'subtitle' => 'Financial returns, platform growth, and operational control in one place.',
        'active' => 'dashboard',
    ])

    <div class="rounded-2xl border border-[#3a2f1c] bg-gradient-to-r from-[#15120b] via-[#1a150d] to-[#20180e] p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Commission Returns</p>
                <h2 class="mt-1 text-2xl font-bold text-[#F4E8C0]">{{ $commissionMode === 'monthly' ? 'Monthly Flat-Fee Model' : 'Per-Sale Percentage Model' }}</h2>
                <p class="mt-2 text-sm text-[#BCA97D]">
                    Current setting: <span class="text-[#E8D39B]">{{ $commissionMode === 'monthly' ? 'Ksh ' . number_format((float) $commissionValue) . ' per approved vendor / month' : number_format((float) $commissionValue, 2) . '% per billable sale' }}</span>
                </p>
            </div>
            <a href="{{ route('superadmin.settings.index') }}" class="lux-btn-secondary px-4 py-2 text-sm">Edit Global Settings</a>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f]/80 p-4">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">This Month Revenue</p>
                <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">Ksh {{ number_format($grossRevenueThisMonth) }}</p>
            </div>
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f]/80 p-4">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">This Month Commission</p>
                <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">Ksh {{ number_format($commissionThisMonth) }}</p>
            </div>
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f]/80 p-4">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Projected Annual Commission</p>
                <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">Ksh {{ number_format($commissionProjectionAnnual) }}</p>
            </div>
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f]/80 p-4">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">All-Time Billable Revenue</p>
                <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">Ksh {{ number_format($grossRevenueAllTime) }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4"><p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Admins</p><p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format($kpis['admins']) }}</p></div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4"><p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Vendors</p><p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format($kpis['vendors']) }}</p></div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4"><p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Customers</p><p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format($kpis['customers']) }}</p></div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4"><p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Orders This Month</p><p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format($ordersThisMonth) }}</p></div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4"><p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Open Tickets</p><p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format($kpis['open_tickets']) }}</p></div>
    </div>

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5" x-data="{
        metric: 'revenue',
        series: @js($monthlySeries),
        maxMap: { revenue: {{ $maxRevenue }}, commission: {{ $maxCommission }}, orders: {{ $maxOrders }} },
        titleMap: { revenue: 'Revenue Trend (6 Months)', commission: 'Commission Return Trend (6 Months)', orders: 'Orders Trend (6 Months)' },
        subtitleMap: { revenue: 'Billable marketplace revenue progression.', commission: 'What the platform earns from your current commission model.', orders: 'Order volume pattern month by month.' },
        colorMap: {
            revenue: 'bg-gradient-to-t from-[#B22222] via-[#C89024] to-[#F2DEA1]',
            commission: 'bg-gradient-to-t from-[#1e3a2d] via-[#2f6f55] to-[#7dd3a0]',
            orders: 'bg-gradient-to-t from-[#1a2f57] via-[#2e5fa6] to-[#85b6ff]'
        },
        metricValue(point) { return Number(point[this.metric] || 0); },
        metricHeight(point) {
            const maxValue = Math.max(1, Number(this.maxMap[this.metric] || 1));
            return Math.max(12, Math.round((this.metricValue(point) / maxValue) * 210));
        },
        metricNumber(point) {
            const value = this.metricValue(point);
            if (this.metric === 'orders') {
                return value.toLocaleString();
            }
            return 'Ksh ' + value.toLocaleString();
        }
    }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-[#F4E8C0]" x-text="titleMap[metric]"></h3>
                <p class="mt-1 text-sm text-[#BCA97D]" x-text="subtitleMap[metric]"></p>
            </div>

            <div class="flex items-center gap-2 rounded-lg border border-[#2f2618] bg-[#111111] p-1">
                <button type="button" @click="metric = 'revenue'" class="rounded-md px-3 py-1 text-xs transition" :class="metric === 'revenue' ? 'bg-[#2a2113] text-[#F3D990]' : 'text-[#BCA97D] hover:text-[#EED79A]'">Revenue</button>
                <button type="button" @click="metric = 'commission'" class="rounded-md px-3 py-1 text-xs transition" :class="metric === 'commission' ? 'bg-[#2a2113] text-[#F3D990]' : 'text-[#BCA97D] hover:text-[#EED79A]'">Commission</button>
                <button type="button" @click="metric = 'orders'" class="rounded-md px-3 py-1 text-xs transition" :class="metric === 'orders' ? 'bg-[#2a2113] text-[#F3D990]' : 'text-[#BCA97D] hover:text-[#EED79A]'">Orders</button>
            </div>
        </div>

        <div class="mt-5 flex h-56 items-end gap-3">
            <template x-for="point in series" :key="point.label + '-' + metric">
                <div class="flex flex-1 flex-col items-center gap-2">
                    <div class="w-full rounded-t-md" :class="colorMap[metric]" :style="`height: ${metricHeight(point)}px`" :title="`${point.label}: ${metricNumber(point)}`"></div>
                    <p class="text-xs text-[#9f8f67]" x-text="point.label"></p>
                </div>
            </template>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h3 class="text-lg font-semibold text-[#F4E8C0]">Order Status Distribution</h3>
            <p class="mt-1 text-sm text-[#BCA97D]">Spot fulfillment bottlenecks quickly.</p>
            <div class="mt-4 space-y-3">
                @foreach ($statusSummary as $row)
                    <div>
                        <div class="mb-1 flex items-center justify-between text-xs text-[#D7C79D]"><span class="uppercase">{{ $row['status'] }}</span><span>{{ number_format($row['count']) }}</span></div>
                        <div class="h-2 rounded-full bg-[#1a150d]">
                            <div class="h-2 rounded-full bg-gradient-to-r from-[#B22222] to-[#D4AF37]" style="width: {{ max(4, (int) round(($row['count'] / $maxStatusCount) * 100)) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h3 class="text-lg font-semibold text-[#F4E8C0]">Top Vendors by Billable Revenue</h3>
            <p class="mt-1 text-sm text-[#BCA97D]">Highest contributors to platform commission potential.</p>
            <div class="mt-4 space-y-3">
                @forelse ($topVendorsByRevenue as $vendor)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#F3E8C2]">{{ $vendor->vendor_store_name ?: $vendor->name }}</p>
                        <p class="mt-1 text-xs text-[#B8A679]">Orders: {{ number_format((int) $vendor->vendor_orders_count) }}</p>
                        <p class="mt-1 text-xs text-[#E8D39B]">Revenue: Ksh {{ number_format((int) ($vendor->revenue_total ?? 0)) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No vendor performance data yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h3 class="text-lg font-semibold text-[#F4E8C0]">Pending Vendors</h3>
            <div class="mt-4 space-y-3 max-h-[360px] overflow-y-auto pr-1">
                @forelse ($vendors->whereNull('vendor_approved_at')->take(12) as $vendor)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C]">
                        {{ $vendor->name }} · {{ $vendor->vendor_store_name }}
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No pending vendors right now.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h3 class="text-lg font-semibold text-[#F4E8C0]">Quick Access</h3>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('superadmin.admins.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Admins</a>
                <a href="{{ route('superadmin.roles.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Roles & Permissions</a>
                <a href="{{ route('superadmin.settings.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Global Settings</a>
                <a href="{{ route('superadmin.audit.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Audit Center</a>
                <a href="{{ route('superadmin.withdrawals.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Withdrawals</a>
                <a href="{{ route('superadmin.health.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Platform Health</a>
            </div>

            <div class="mt-5 rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Notification Throttle</p>
                <p class="mt-1 text-sm text-[#E8D39B]">{{ $supportStatusNotifyThrottleMinutes }} minutes</p>
            </div>
        </div>
    </div>
</section>
@endsection
