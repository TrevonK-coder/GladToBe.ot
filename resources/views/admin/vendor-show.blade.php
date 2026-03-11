@extends('layouts.app')

@section('title', 'GTB Admin | Vendor Details')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('admin.partials.nav', [
        'title' => 'Vendor Details',
        'subtitle' => 'Full view of vendor profile, products and order performance.',
        'active' => 'vendors',
    ])

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-[#F4E8C0]">{{ $vendor->vendor_store_name ?: $vendor->name }}</h2>
                <p class="mt-1 text-sm text-[#BCA97D]">{{ $vendor->email }} @if($vendor->phone)· {{ $vendor->phone }}@endif</p>
                <p class="mt-1 text-xs text-[#9f8f67]">Username: {{ $vendor->vendor_username ?: '—' }} @if($vendor->vendor_shop_location)· Location: {{ $vendor->vendor_shop_location }}@endif</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-[#9f8f67]">Status</p>
                @if ($vendor->vendor_approved_at)
                    <span class="mt-1 inline-flex rounded-full border border-[#2f2618] bg-[#132017] px-2 py-0.5 text-[11px] text-[#8EDB9C]">Approved</span>
                @else
                    <span class="mt-1 inline-flex rounded-full border border-[#2f2618] bg-[#2a1414] px-2 py-0.5 text-[11px] text-[#F2B9B9]">Pending</span>
                @endif
                <p class="mt-2 text-xs text-[#9f8f67]">Joined {{ optional($vendor->created_at)->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            @if(auth()->user()?->canApproveVendors())
                <form action="{{ route('admin.vendors.approval.update', $vendor) }}" method="POST">
                    @csrf
                    <input type="hidden" name="approved" value="{{ $vendor->vendor_approved_at ? 0 : 1 }}">
                    <button class="rounded-lg border border-[#D4AF37]/40 bg-[#1a150d] px-3 py-1.5 text-xs font-semibold text-[#EFD792]">{{ $vendor->vendor_approved_at ? 'Unapprove Vendor' : 'Approve Vendor' }}</button>
                </form>
            @endif

            <a href="{{ route('vendors.show', ['slug' => $vendor->vendorProfileSlug()]) }}" target="_blank" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#D8C79C]">View Public Store</a>

            <a href="{{ route('admin.orders.index', ['vendor_id' => $vendor->id]) }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#D8C79C]">Open Vendor Orders</a>
        </div>

        @if($vendor->vendor_tagline || $vendor->vendor_bio)
            <div class="mt-4 rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                @if($vendor->vendor_tagline)
                    <p class="text-sm font-semibold text-[#E7D8B0]">{{ $vendor->vendor_tagline }}</p>
                @endif
                @if($vendor->vendor_bio)
                    <p class="mt-1 text-sm text-[#BCA97D]">{{ $vendor->vendor_bio }}</p>
                @endif
            </div>
        @endif
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Products</p>
            <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format((int) $vendor->vendor_products_count) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Orders</p>
            <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format((int) $vendor->vendor_orders_count) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Units Sold</p>
            <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">{{ number_format((int) ($vendor->units_sold ?? 0)) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Revenue</p>
            <p class="mt-1 text-2xl font-bold text-[#F3DE9C]">Ksh {{ number_format((int) ($vendor->revenue_total ?? 0)) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <h3 class="text-base font-semibold text-[#F4E8C0]">Order Status Distribution</h3>
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach (['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'] as $status)
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] px-3 py-2">
                        <p class="text-[11px] uppercase tracking-[0.14em] text-[#9f8f67]">{{ $status }}</p>
                        <p class="mt-1 text-lg font-semibold text-[#EED79A]">{{ number_format((int) ($statusCounts[$status] ?? 0)) }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
            <h3 class="text-base font-semibold text-[#F4E8C0]">Contact & Store Links</h3>
            <div class="mt-3 space-y-2 text-sm text-[#CDBB92]">
                <p><span class="text-[#9f8f67]">Website:</span> {{ $vendor->vendor_website ?: '—' }}</p>
                <p><span class="text-[#9f8f67]">Instagram:</span> {{ $vendor->vendor_instagram ?: '—' }}</p>
                <p><span class="text-[#9f8f67]">WhatsApp:</span> {{ $vendor->vendor_whatsapp ?: '—' }}</p>
                <p><span class="text-[#9f8f67]">Payout:</span> {{ strtoupper((string) ($vendor->vendor_payout_method ?: '—')) }} @if($vendor->vendor_payout_phone)· {{ $vendor->vendor_payout_phone }}@endif</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
        <h3 class="text-base font-semibold text-[#F4E8C0]">Recent Products</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                        <th class="px-3 py-2">Name</th>
                        <th class="px-3 py-2">Category</th>
                        <th class="px-3 py-2">Price</th>
                        <th class="px-3 py-2">Orders</th>
                        <th class="px-3 py-2">Revenue</th>
                        <th class="px-3 py-2">Stock</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                            <td class="px-3 py-2">{{ $product->name }}</td>
                            <td class="px-3 py-2">{{ $product->category }}</td>
                            <td class="px-3 py-2">Ksh {{ number_format((int) $product->price) }}</td>
                            <td class="px-3 py-2">{{ number_format((int) ($product->orders_count ?? 0)) }}</td>
                            <td class="px-3 py-2">Ksh {{ number_format((int) ($product->revenue_total ?? 0)) }}</td>
                            <td class="px-3 py-2">{{ number_format((int) $product->stock) }}</td>
                            <td class="px-3 py-2">{{ $product->is_active ? 'Active' : 'Inactive' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-5 text-center text-[#BCA97D]">No products for this vendor yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
        <h3 class="text-base font-semibold text-[#F4E8C0]">Recent Orders</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                        <th class="px-3 py-2">Order</th>
                        <th class="px-3 py-2">Product</th>
                        <th class="px-3 py-2">Customer</th>
                        <th class="px-3 py-2">Amount</th>
                        <th class="px-3 py-2">Payment</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Placed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                            <td class="px-3 py-2">{{ $order->order_number }}</td>
                            <td class="px-3 py-2">{{ optional($order->product)->name ?: 'Product deleted' }}</td>
                            <td class="px-3 py-2">{{ $order->customer_name }}</td>
                            <td class="px-3 py-2">Ksh {{ number_format((int) $order->total_amount) }}</td>
                            <td class="px-3 py-2 uppercase">{{ $order->payment_method }}</td>
                            <td class="px-3 py-2 uppercase">{{ $order->status }}</td>
                            <td class="px-3 py-2 text-xs text-[#B8A679]">{{ optional($order->placed_at)->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-5 text-center text-[#BCA97D]">No orders for this vendor yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
