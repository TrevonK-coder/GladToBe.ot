@extends('layouts.app')

@section('title', 'GTB Vendor | Products')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('vendor.partials.nav')

    <div class="overflow-hidden rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#281F28] px-5 py-4">
            <div>
                <h2 class="text-lg font-semibold text-[#E2D9D2]">My Products</h2>
                <p class="mt-1 text-sm text-[#A89C91]">Manage your product listings, stock, and pricing.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('vendor.products.export') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#C4B9B0]">Export CSV</a>
                <a href="{{ route('vendor.products.create') }}" class="lux-btn-primary rounded-lg px-4 py-2 text-sm">Add Product</a>
            </div>
        </div>

        <form method="GET" action="{{ route('vendor.products') }}" class="grid gap-2 border-b border-[#281F28] px-5 py-3 md:grid-cols-12">
            <input name="q" list="vendor-product-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['q'] ?? '' }}" placeholder="Search product name..." class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-5">
            <datalist id="vendor-product-search-suggestions">
                @foreach (($products ?? collect()) as $suggestionProduct)
                    <option value="{{ $suggestionProduct->name }}"></option>
                    @if($suggestionProduct->category)
                        <option value="{{ $suggestionProduct->category }}"></option>
                    @endif
                @endforeach
            </datalist>
            <select name="category" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
                <option value="">All categories</option>
                @foreach (($categories ?? collect()) as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
                <option value="">All status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
            </select>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-[#121212] text-xs uppercase tracking-[0.16em] text-[#8B807B]">
                    <tr>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Price</th>
                        <th class="px-5 py-3">Stock</th>
                        <th class="px-5 py-3">Last Order</th>
                        <th class="px-5 py-3">Revenue</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr class="border-t border-[#2a2a2a]">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <!--<img src="{{ $product->image_path ? asset($product->image_path) : asset('img/header1.webp') }}" alt="{{ $product->name }}" class="h-10 w-10 rounded-md object-cover"> -->
                                    <img src="{{ $product->image_path ? asset('storage/'.$product->image_path) : asset('img/header1.webp') }}"
                                        alt="{{ $product->name }}" 
                                        class="h-10 w-10 rounded-md object-cover">
                                    <span class="font-medium text-[#E2D9D2]">{{ $product->name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-[#BAAFA5]">{{ $product->category }}</td>
                            <td class="px-5 py-3 text-[#F094C1]">Ksh {{ number_format($product->price) }}</td>
                            <td class="px-5 py-3 text-[#BAAFA5]">{{ number_format($product->stock) }}</td>
                            <td class="px-5 py-3 text-[#BAAFA5]">
                                @if($product->last_ordered_at)
                                    {{ \Illuminate\Support\Carbon::parse($product->last_ordered_at)->format('d M Y') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3 text-[#BAAFA5]">Ksh {{ number_format((int) ($product->revenue_total ?? 0)) }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full border border-[#281F28] bg-[#120E12] px-2.5 py-1 text-xs text-[#C4B9B0]">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('vendor.products.edit', $product) }}" class="rounded-md border border-[#312531] px-2.5 py-1 text-xs text-[#C4B9B0]">Edit</a>
                                    <form action="{{ route('vendor.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Delete this product?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-md border border-[#B22222]/50 px-2.5 py-1 text-xs text-[#F2B9B9]">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-[#A89C91]">No products yet. Create your first product to start selling.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
