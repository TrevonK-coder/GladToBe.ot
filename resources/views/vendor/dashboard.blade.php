@extends('layouts.app')

@section('title', 'GTB Vendor | Dashboard')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl pb-10 pt-4 md:py-10">
    @include('vendor.partials.nav')

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Products</p>
            <p class="mt-2 text-2xl font-bold text-[#F3DE9C] md:text-3xl">{{ $stats['products'] }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Orders</p>
            <p class="mt-2 text-2xl font-bold text-[#F3DE9C] md:text-3xl">{{ number_format($stats['orders']) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Gross Sales</p>
            <p class="mt-2 text-2xl font-bold text-[#F3DE9C] md:text-3xl">Ksh {{ number_format($stats['gross_sales']) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Monthly Revenue</p>
            <p class="mt-2 text-2xl font-bold text-[#F3DE9C] md:text-3xl">Ksh {{ number_format($stats['monthly_revenue']) }}</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Units Sold</p>
            <p class="mt-2 text-2xl font-bold text-[#F3DE9C]">{{ number_format($stats['units_sold']) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Average Order Value</p>
            <p class="mt-2 text-2xl font-bold text-[#F3DE9C]">Ksh {{ number_format($stats['avg_order_value'], 2) }}</p>
        </div>
    </div>

    @php
        $maxRevenue = max(1, collect($revenueSeries)->max('revenue'));
    @endphp

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5" x-data='{ series: @json($revenueSeries), maxRevenue: {{ $maxRevenue }} }'>
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Revenue Trend (7 Days)</h2>
            <p class="mt-1 text-sm text-[#BCA97D]">Quick daily snapshot of vendor sales performance.</p>

            <div class="mt-5 flex h-48 items-end gap-3">
                <template x-for="point in series" :key="point.label">
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <div class="w-full rounded-t-md bg-gradient-to-t from-[#B22222] via-[#D4AF37] to-[#F2DEA1]" :style="`height: ${Math.max(12, Math.round((point.revenue / maxRevenue) * 170))}px`"></div>
                        <p class="text-xs text-[#9f8f67]" x-text="point.label"></p>
                    </div>
                </template>
            </div>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Top Performing Products</h2>
            <div class="mt-4 space-y-3">
                @forelse ($topProducts as $product)
                    <div class="flex items-center gap-3 rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <img src="{{ $product['image'] ? asset($product['image']) : asset('img/header1.png') }}" alt="{{ $product['name'] }}" class="h-12 w-12 rounded-md object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-[#F3E8C2]">{{ $product['name'] }}</p>
                            <p class="text-xs text-[#B8A679]">{{ number_format($product['orders_count']) }} orders · {{ number_format($product['units_sold']) }} units</p>
                        </div>
                        <p class="text-sm font-semibold text-[#E5C56A]">Ksh {{ number_format($product['revenue_total']) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No product performance data yet. Add products and orders to populate insights.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Recent Orders</h2>
            <div class="mt-4 space-y-3">
                @forelse ($recentOrders as $order)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#F3E8C2]">{{ $order->order_number }}</p>
                            <span class="rounded-full border border-[#2f2618] bg-[#16110a] px-2 py-0.5 text-[11px] uppercase text-[#D8C79C]">{{ $order->status }}</span>
                        </div>
                        <p class="mt-1 text-xs text-[#B8A679]">{{ $order->customer_name }} · {{ optional($order->product)->name }}</p>
                        <p class="mt-1 text-xs text-[#E5C56A]">Ksh {{ number_format($order->total_amount) }} · {{ optional($order->placed_at)->format('d M Y') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#BCA97D]">No recent orders available.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Quick Actions</h2>
            <div class="mt-4 grid gap-3">
                <a href="{{ route('vendor.products.create') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Add a new product</a>
                <a href="{{ route('vendor.orders.create') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Create an order record</a>
                <a href="{{ route('vendor.shipping.index') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Create and track shipments</a>
                <a href="{{ route('vendor.sales') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Open detailed sales analytics</a>
                <a href="{{ route('vendor.support') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">Support tickets (Open: {{ $openSupportTickets }})</a>
                <a href="{{ route('vendor.activity') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-4 py-3 text-sm text-[#D8C79C] transition hover:border-[#D4AF37]/45">View activity trail</a>
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#F4E8C0]">Recent Activity</h2>
        <div class="mt-4 space-y-2">
            @forelse ($recentActivity as $activity)
                <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                    <p class="text-sm text-[#E7D8B0]">{{ $activity->description }}</p>
                    <p class="mt-1 text-xs text-[#9f8f67]">{{ optional($activity->created_at)->format('d M Y H:i') }} · {{ $activity->action }}</p>
                </div>
            @empty
                <p class="text-sm text-[#BCA97D]">No activity logged yet.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
