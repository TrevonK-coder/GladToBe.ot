@extends('layouts.app')

@section('title', 'GTB Vendor | Dashboard')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl pb-10 pt-4 md:py-10">
    @include('vendor.partials.nav')

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Products</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB] md:text-3xl">{{ $stats['products'] }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Orders</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB] md:text-3xl">{{ number_format($stats['orders']) }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Gross Sales</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB] md:text-3xl">Ksh {{ number_format($stats['gross_sales']) }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Monthly Revenue</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB] md:text-3xl">Ksh {{ number_format($stats['monthly_revenue']) }}</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Units Sold</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB]">{{ number_format($stats['units_sold']) }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Average Order Value</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($stats['avg_order_value'], 2) }}</p>
        </div>
    </div>

    @php
        $maxRevenue = max(1, collect($revenueSeries)->max('revenue'));
    @endphp

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5" x-data='{ series: @json($revenueSeries), maxRevenue: {{ $maxRevenue }} }'>
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Revenue Trend (7 Days)</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Quick daily snapshot of vendor sales performance.</p>

            <div class="mt-5 flex h-48 items-end gap-3">
                <template x-for="point in series" :key="point.label">
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <div class="w-full rounded-t-md bg-gradient-to-t from-[#B22222] via-[#E74F98] to-[#D5C9BE]" :style="`height: ${Math.max(12, Math.round((point.revenue / maxRevenue) * 170))}px`"></div>
                        <p class="text-xs text-[#8B807B]" x-text="point.label"></p>
                    </div>
                </template>
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Top Performing Products</h2>
            <div class="mt-4 space-y-3">
                @forelse ($topProducts as $product)
                    <div class="flex items-center gap-3 rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <img src="{{ $product['image'] ? asset($product['image']) : asset('img/header1.webp') }}" alt="{{ $product['name'] }}" class="h-12 w-12 rounded-md object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-[#E3DAD2]">{{ $product['name'] }}</p>
                            <p class="text-xs text-[#A19690]">{{ number_format($product['orders_count']) }} orders · {{ number_format($product['units_sold']) }} units</p>
                        </div>
                        <p class="text-sm font-semibold text-[#F094C1]">Ksh {{ number_format($product['revenue_total']) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No product performance data yet. Add products and orders to populate insights.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Orders</h2>
            <div class="mt-4 space-y-3">
                @forelse ($recentOrders as $order)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#E3DAD2]">{{ $order->order_number }}</p>
                            <span class="rounded-full border border-[#281F28] bg-[#120E12] px-2 py-0.5 text-[11px] uppercase text-[#C4B9B0]">{{ $order->status }}</span>
                        </div>
                        <p class="mt-1 text-xs text-[#A19690]">{{ $order->customer_name }} · {{ optional($order->product)->name }}</p>
                        <p class="mt-1 text-xs text-[#F094C1]">Ksh {{ number_format($order->total_amount) }} · {{ optional($order->placed_at)->format('d M Y') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No recent orders available.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Quick Actions</h2>
            <div class="mt-4 grid gap-3">
                <a href="{{ route('vendor.products.create') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-3 text-sm text-[#C4B9B0] transition hover:border-[#E74F98]/45">Add a new product</a>
                <a href="{{ route('vendor.orders.create') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-3 text-sm text-[#C4B9B0] transition hover:border-[#E74F98]/45">Create an order record</a>
                <a href="{{ route('vendor.shipping.index') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-3 text-sm text-[#C4B9B0] transition hover:border-[#E74F98]/45">Create and track shipments</a>
                <a href="{{ route('vendor.sales') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-3 text-sm text-[#C4B9B0] transition hover:border-[#E74F98]/45">Open detailed sales analytics</a>
                <a href="{{ route('vendor.support') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-3 text-sm text-[#C4B9B0] transition hover:border-[#E74F98]/45">Support tickets (Open: {{ $openSupportTickets }})</a>
                <a href="{{ route('vendor.activity') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-3 text-sm text-[#C4B9B0] transition hover:border-[#E74F98]/45">View activity trail</a>
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Activity</h2>
        <div class="mt-4 space-y-2">
            @forelse ($recentActivity as $activity)
                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <p class="text-sm text-[#D5CBC2]">{{ $activity->description }}</p>
                    <p class="mt-1 text-xs text-[#8B807B]">{{ optional($activity->created_at)->format('d M Y H:i') }} · {{ $activity->action }}</p>
                </div>
            @empty
                <p class="text-sm text-[#A89C91]">No activity logged yet.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
