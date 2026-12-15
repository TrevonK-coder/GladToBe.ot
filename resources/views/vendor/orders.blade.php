@extends('layouts.app')

@section('title', 'GTB Vendor | Orders')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('vendor.partials.nav')

    @php
        $statuses = ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'];
    @endphp

    <div class="overflow-hidden rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#281F28] px-5 py-4">
            <div>
                <h2 class="text-lg font-semibold text-[#E2D9D2]">Order Management</h2>
                <p class="mt-1 text-sm text-[#A89C91]">Track order statuses and keep your sales records updated.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('vendor.orders.export') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#C4B9B0]">Export CSV</a>
                <a href="{{ route('vendor.orders.create') }}" class="lux-btn-primary rounded-lg px-4 py-2 text-sm">Add Order</a>
            </div>
        </div>

        <form method="GET" action="{{ route('vendor.orders') }}" class="grid gap-2 border-b border-[#281F28] px-5 py-3 md:grid-cols-12">
            <input name="q" list="vendor-order-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['q'] ?? '' }}" placeholder="Order # / customer" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
            <datalist id="vendor-order-search-suggestions">
                @foreach ($orders as $suggestionOrder)
                    <option value="{{ $suggestionOrder->order_number }}"></option>
                    <option value="{{ $suggestionOrder->customer_name }}"></option>
                    @if($suggestionOrder->customer_email)
                        <option value="{{ $suggestionOrder->customer_email }}"></option>
                    @endif
                @endforeach
            </datalist>
            <select name="status" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($currentStatus === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="product_id" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
                <option value="">All products</option>
                @foreach (($productsForFilter ?? collect()) as $productOption)
                    <option value="{{ $productOption->id }}" @selected(($filters['product_id'] ?? '') == $productOption->id)>{{ $productOption->name }}</option>
                @endforeach
            </select>
            <input type="date" name="from_date" onchange="this.form.submit()" value="{{ $filters['from_date'] ?? '' }}" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <input type="date" name="to_date" onchange="this.form.submit()" value="{{ $filters['to_date'] ?? '' }}" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-[#121212] text-xs uppercase tracking-[0.16em] text-[#8B807B]">
                    <tr>
                        <th class="px-5 py-3">Order #</th>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Qty</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Placed</th>
                        <th class="px-5 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="border-t border-[#2a2a2a]">
                            <td class="px-5 py-3 font-medium text-[#E2D9D2]">{{ $order->order_number }}</td>
                            <td class="px-5 py-3 text-[#BAAFA5]">{{ optional($order->product)->name ?? 'Deleted Product' }}</td>
                            <td class="px-5 py-3 text-[#BAAFA5]">{{ $order->customer_name }}</td>
                            <td class="px-5 py-3 text-[#BAAFA5]">{{ number_format($order->quantity) }}</td>
                            <td class="px-5 py-3 text-[#F094C1]">Ksh {{ number_format($order->total_amount) }}</td>
                            <td class="px-5 py-3">
                                <details class="group inline-block">
                                    <summary class="cursor-pointer list-none rounded-full border border-[#281F28] bg-[#120E12] px-2.5 py-1 text-xs uppercase text-[#C4B9B0]">{{ $order->status }}</summary>
                                    <form action="{{ route('vendor.orders.status.update', $order) }}" method="POST" onsubmit="const hint=this.querySelector('.js-updating'); if(hint){hint.classList.remove('hidden');}" class="mt-2 flex items-center gap-2 rounded-lg border border-[#281F28] bg-[#111111] p-2">
                                        @csrf
                                        <select name="status" onchange="const hint=this.form.querySelector('.js-updating'); if(hint){hint.classList.remove('hidden');} this.form.submit()" class="h-8 rounded-md border border-[#312531] bg-[#0f0f0f] px-2 text-[11px] text-[#C4B9B0]">
                                            @foreach ($statuses as $statusOption)
                                                <option value="{{ $statusOption }}" @selected($order->status === $statusOption)>{{ strtoupper($statusOption) }}</option>
                                            @endforeach
                                        </select>
                                        <span class="js-updating hidden text-[10px] text-[#A89C91]">Updating…</span>
                                    </form>
                                </details>
                            </td>
                            <td class="px-5 py-3 text-[#BAAFA5]">{{ optional($order->placed_at)->format('d M Y') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('vendor.orders.edit', $order) }}" class="rounded-md border border-[#312531] px-2.5 py-1 text-xs text-[#C4B9B0]">Edit</a>
                                    <a href="{{ route('vendor.support', ['source' => 'order', 'entity_id' => $order->id]) }}" class="rounded-md border border-[#312531] px-2.5 py-1 text-xs text-[#C4B9B0]">Report Issue</a>
                                    <form action="{{ route('vendor.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Delete this order?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-md border border-[#B22222]/50 px-2.5 py-1 text-xs text-[#F2B9B9]">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-[#A89C91]">No orders found. Add your first order entry.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
