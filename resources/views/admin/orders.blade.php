@extends('layouts.app')

@section('title', 'GTB Admin | Orders')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Order Oversight',
        'subtitle' => 'Monitor all marketplace orders and status distribution.',
        'active' => 'orders',
    ])

    @php
        $statuses = ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'];
    @endphp

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach (['pending', 'paid', 'processing', 'shipped', 'completed'] as $status)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-[#8B807B]">{{ $status }}</p>
                <p class="mt-1 text-xl font-bold text-[#D4C7BB]">{{ number_format((int) ($statusCounts[$status] ?? 0)) }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-3">
        @if(!empty($filters['vendor_id']))
            <input type="hidden" name="vendor_id" value="{{ $filters['vendor_id'] }}">
        @endif
        <div class="grid gap-2 md:grid-cols-12">
            <input name="q" list="admin-order-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['q'] }}" placeholder="Order #, customer, email, vendor" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-8">
            <datalist id="admin-order-search-suggestions">
                @foreach ($orders as $suggestionOrder)
                    <option value="{{ $suggestionOrder->order_number }}"></option>
                    <option value="{{ $suggestionOrder->customer_name }}"></option>
                    @if($suggestionOrder->customer_email)
                        <option value="{{ $suggestionOrder->customer_email }}"></option>
                    @endif
                    @if(optional($suggestionOrder->user)->vendor_store_name)
                        <option value="{{ optional($suggestionOrder->user)->vendor_store_name }}"></option>
                    @elseif(optional($suggestionOrder->user)->name)
                        <option value="{{ optional($suggestionOrder->user)->name }}"></option>
                    @endif
                @endforeach
            </datalist>
            <select name="status" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
                <option value="all" @selected($filters['status'] === 'all')>All statuses</option>
                @foreach (['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'] as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        @if(!empty($filters['vendor_id']))
            <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-[#A89C91]">
                <span class="rounded-full border border-[#281F28] bg-[#111111] px-2 py-0.5">Vendor filter active</span>
                <a href="{{ route('orders.index', ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? 'all']) }}" class="text-[#F094C1] hover:underline">Clear vendor filter</a>
            </div>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                    <th class="px-3 py-3">Order</th>
                    <th class="px-3 py-3">Vendor</th>
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Amount</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Placed</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                        <td class="px-3 py-3">
                            <a href="{{ route('admin.orders.detail', ['order' => $order->id]) }}" class="font-semibold hover:underline text-[#D4C7BB]">
                                {{ $order->order_number }}
                            </a>
                            <p class="text-xs text-[#A19690]">{{ optional($order->product)->name ?: 'Product deleted' }}</p>
                        </td>
                        <td class="px-3 py-3 text-xs text-[#A19690]">{{ optional($order->user)->vendor_store_name ?: optional($order->user)->name ?: 'Vendor' }}</td>
                        
                        <td class="px-3 py-3">Ksh {{ number_format((int) $order->total_amount) }}</td>
                        <td class="px-3 py-3">
                            <details class="group inline-block">
                                <summary class="cursor-pointer list-none rounded-full border border-[#281F28] bg-[#111111] px-2 py-0.5 text-[11px] uppercase">{{ $order->status }}</summary>
                                <form action="{{ route('admin.orders.status.update', $order) }}" method="POST" onsubmit="const hint=this.querySelector('.js-updating'); if(hint){hint.classList.remove('hidden');}" class="mt-2 flex items-center gap-2 rounded-lg border border-[#281F28] bg-[#111111] p-2">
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
                        <td class="px-3 py-3 text-xs text-[#A19690]">{{ optional($order->placed_at)->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-center text-[#A89C91]">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
</section>
@endsection
