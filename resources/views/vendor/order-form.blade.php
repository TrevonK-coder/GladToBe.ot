@extends('layouts.app')

@section('title', $order ? 'GTB Vendor | Edit Order' : 'GTB Vendor | Add Order')

@section('content')
<section class="mx-auto w-[95%] max-w-4xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5 md:p-6">
        <h2 class="text-xl font-semibold text-[#E2D9D2]">{{ $order ? 'Edit Order' : 'Add Order' }}</h2>
        <p class="mt-1 text-sm text-[#A89C91]">Capture and manage order details for accurate analytics.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ $order ? route('vendor.orders.update', $order) : route('vendor.orders.store') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            @if ($order)
                @method('PUT')
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Product</label>
                    <select name="vendor_product_id" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <option value="">Select product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" data-price="{{ $product->price }}" @selected((int) old('vendor_product_id', $order?->vendor_product_id) === $product->id)>
                                {{ $product->name }} (Ksh {{ number_format($product->price) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Status</label>
                    <select name="status" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        @foreach (['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $order?->status ?? 'pending') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-[#8B807B]">Transitions are enforced (example: pending cannot go directly to refunded).</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Customer Name</label>
                    <input name="customer_name" required value="{{ old('customer_name', $order?->customer_name) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Customer Email</label>
                    <input type="email" name="customer_email" value="{{ old('customer_email', $order?->customer_email) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Quantity</label>
                    <input type="number" min="1" name="quantity" required value="{{ old('quantity', $order?->quantity ?? 1) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Unit Price (Ksh)</label>
                    <input type="number" min="1" name="unit_price" required value="{{ old('unit_price', $order?->unit_price ?? 1000) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Placed At</label>
                    <input type="datetime-local" name="placed_at" required value="{{ old('placed_at', optional($order?->placed_at)->format('Y-m-d\\TH:i') ?? now()->format('Y-m-d\\TH:i')) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Notes (optional)</label>
                <textarea name="notes" rows="4" class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">{{ old('notes', $order?->notes) }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">{{ $order ? 'Update Order' : 'Create Order' }}</button>
                <a href="{{ route('vendor.orders') }}" class="lux-btn-secondary rounded-lg px-5 py-2 text-sm">Cancel</a>
            </div>
        </form>
    </div>
</section>
@endsection
