@extends('layouts.app')

@section('title', 'GTB Admin | Analytics')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('admin.partials.nav', [
        'title' => 'Analytics',
        'subtitle' => 'Monitor operational performance and short-term trends.',
        'active' => 'analytics',
    ])

    <form method="GET" action="{{ route('admin.analytics.index') }}" class="flex flex-wrap items-center gap-2 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-3">
        @foreach (['7d' => 'Last 7 Days', '30d' => 'Last 30 Days', '90d' => 'Last 90 Days'] as $value => $label)
            <button name="range" value="{{ $value }}" class="rounded-full border px-3 py-1.5 text-xs {{ $range === $value ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91] hover:border-[#E74F98]/40 hover:text-[#D1C3B7]' }}">{{ $label }}</button>
        @endforeach
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Revenue ({{ $days }}d)</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($kpis['revenue']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Orders ({{ $days }}d)</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['orders']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">New Customers ({{ $days }}d)</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['new_customers']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">New Vendors ({{ $days }}d)</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['new_vendors']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Open Tickets</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['open_tickets']) }}</p></div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4"><p class="text-xs text-[#8B807B] uppercase tracking-[0.16em]">Pending Withdrawals</p><p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format($kpis['pending_withdrawals']) }}</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Daily Performance</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm text-[#D5CBC2]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                            <th class="px-2 py-2">Date</th>
                            <th class="px-2 py-2">Orders</th>
                            <th class="px-2 py-2">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dailyPerformance as $row)
                            <tr class="border-t border-[#281F28]">
                                <td class="px-2 py-2">{{ \Illuminate\Support\Carbon::parse($row->period)->format('d M Y') }}</td>
                                <td class="px-2 py-2">{{ number_format((int) $row->orders_count) }}</td>
                                <td class="px-2 py-2">Ksh {{ number_format((int) $row->revenue_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-2 py-4 text-[#A89C91]">No order activity for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Top Vendors ({{ $days }}d)</h2>
            <div class="mt-4 space-y-3">
                @forelse ($topVendors as $vendor)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-sm font-semibold text-[#E3DAD2]">{{ $vendor->vendor_store_name ?: $vendor->name }}</p>
                        <p class="mt-1 text-xs text-[#A19690]">Orders: {{ number_format((int) ($vendor->orders_count ?? 0)) }}</p>
                        <p class="mt-1 text-xs text-[#CFC1B4]">Revenue: Ksh {{ number_format((int) ($vendor->revenue_total ?? 0)) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No vendor data available for this range.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Revenue by Payment Method --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Revenue by Payment Method ({{ $days }}d)</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-sm text-[#D5CBC2]">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                        <th class="px-3 py-2">Method</th>
                        <th class="px-3 py-2">Payments</th>
                        <th class="px-3 py-2">Revenue</th>
                        <th class="px-3 py-2">Success</th>
                        <th class="px-3 py-2">Failed</th>
                        <th class="px-3 py-2">Success Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($paymentMethodBreakdown as $pm)
                        @php
                            $total = (int) $pm->payments_count;
                            $successCount = (int) $pm->success_count;
                            $failedCount = (int) $pm->failed_count;
                            $successRate = $total > 0 ? round(($successCount / $total) * 100) : 0;
                        @endphp
                        <tr class="border-t border-[#281F28]">
                            <td class="px-3 py-2">
                                <span class="inline-block rounded-full border border-[#312531] bg-[#111111] px-2 py-0.5 text-[11px] uppercase">{{ $pm->method }}</span>
                            </td>
                            <td class="px-3 py-2">{{ number_format($total) }}</td>
                            <td class="px-3 py-2 font-semibold text-[#D4C7BB]">Ksh {{ number_format((int) $pm->total_amount) }}</td>
                            <td class="px-3 py-2 text-emerald-400">{{ number_format($successCount) }}</td>
                            <td class="px-3 py-2 text-red-400">{{ number_format($failedCount) }}</td>
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-16 rounded-full bg-[#161116] overflow-hidden">
                                        <div class="h-full rounded-full {{ $successRate >= 80 ? 'bg-emerald-500' : ($successRate >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $successRate }}%"></div>
                                    </div>
                                    <span class="text-xs text-[#A89C91]">{{ $successRate }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4 text-[#A89C91]">No payment data for this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
