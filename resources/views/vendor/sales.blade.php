@extends('layouts.app')

@section('title', 'GTB Vendor | Sales')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('vendor.partials.nav')

    <div class="mb-4 flex justify-end">
        <a href="{{ route('vendor.sales.export') }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#D8C79C]">Export CSV</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Gross Sales</p>
            <p class="mt-2 text-3xl font-bold text-[#F3DE9C]">Ksh {{ number_format($stats['gross_sales']) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Units Sold</p>
            <p class="mt-2 text-3xl font-bold text-[#F3DE9C]">{{ number_format($stats['units_sold']) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Orders</p>
            <p class="mt-2 text-3xl font-bold text-[#F3DE9C]">{{ number_format($stats['orders']) }}</p>
        </div>
    </div>

    @php
        $maxRevenue = max(1, collect($revenueSeries)->max('revenue'));
    @endphp

    <div class="mt-6 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5" x-data='{ series: @json($revenueSeries), maxRevenue: {{ $maxRevenue }} }'>
        <h2 class="text-lg font-semibold text-[#F4E8C0]">14-Day Revenue Trend</h2>
        <p class="mt-1 text-sm text-[#BCA97D]">Daily revenue bars based on your recorded orders.</p>
        <div class="mt-5 flex h-52 items-end gap-2">
            <template x-for="point in series" :key="point.label + point.revenue">
                <div class="flex flex-1 flex-col items-center gap-2">
                    <div class="w-full rounded-t-md bg-gradient-to-t from-[#B22222] via-[#D4AF37] to-[#F2DEA1]" :style="`height: ${Math.max(10, Math.round((point.revenue / maxRevenue) * 185))}px`"></div>
                    <p class="text-[11px] text-[#9f8f67]" x-text="point.label"></p>
                </div>
            </template>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <div class="border-b border-[#2f2618] px-5 py-4">
            <h2 class="text-lg font-semibold text-[#F4E8C0]">Sales by Product</h2>
            <p class="mt-1 text-sm text-[#BCA97D]">Real breakdown from your vendor order records.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-[#121212] text-xs uppercase tracking-[0.16em] text-[#9f8f67]">
                    <tr>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Orders</th>
                        <th class="px-5 py-3">Units</th>
                        <th class="px-5 py-3">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($salesRows as $row)
                        <tr class="border-t border-[#2a2a2a]">
                            <td class="px-5 py-3 font-medium text-[#F4E8C0]">{{ $row['product_name'] }}</td>
                            <td class="px-5 py-3 text-[#CDBB92]">{{ $row['category'] }}</td>
                            <td class="px-5 py-3 text-[#CDBB92]">{{ number_format($row['orders']) }}</td>
                            <td class="px-5 py-3 text-[#CDBB92]">{{ number_format($row['units']) }}</td>
                            <td class="px-5 py-3 text-[#E5C56A]">Ksh {{ number_format($row['revenue']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-[#BCA97D]">No sales data available for this vendor account.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
