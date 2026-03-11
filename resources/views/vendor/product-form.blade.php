@extends('layouts.app')

@section('title', $product ? 'GTB Vendor | Edit Product' : 'GTB Vendor | Add Product')

@section('content')
<section class="mx-auto w-[95%] max-w-4xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5 md:p-6">
        <h2 class="text-xl font-semibold text-[#F4E8C0]">{{ $product ? 'Edit Product' : 'Add Product' }}</h2>
        <p class="mt-1 text-sm text-[#BCA97D]">Maintain your listing details to keep your storefront current.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ $product ? route('vendor.products.update', $product) : route('vendor.products.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4" x-data="{ type: '{{ old('product_type', $product?->product_type ?? 'physical') }}' }">
            @csrf
            @if ($product)
                @method('PUT')
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Product Name</label>
                    <input name="name" required value="{{ old('name', $product?->name) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div class="space-y-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Category</label>
                    <select name="category_id" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        <option value="">Select existing category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', optional($categories->firstWhere('name', $product?->category))->id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <input name="category" list="vendor-categories" value="{{ old('category') }}" placeholder="Or type a new category" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    <datalist id="vendor-categories">
                        @foreach ($categories as $category)
                            <option value="{{ $category->name }}"></option>
                        @endforeach
                    </datalist>
                    <p class="text-xs text-[#9f8f67]">Choose an existing category or type a new one.</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Product Type</label>
                    <select name="product_type" x-model="type" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        <option value="physical" @selected(old('product_type', $product?->product_type) === 'physical')>Physical</option>
                        <option value="digital" @selected(old('product_type', $product?->product_type) === 'digital')>Digital</option>
                        <option value="both" @selected(old('product_type', $product?->product_type) === 'both')>Both Physical + Digital</option>
                        <option value="event_ticket" @selected(old('product_type', $product?->product_type) === 'event_ticket')>Event Ticket</option>
                    </select>
                </div>
            </div>

            <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-4 space-y-3" x-show="type === 'event_ticket'" x-cloak>
                <h3 class="text-sm font-semibold text-[#F4E8C0]">Event Ticket Setup</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Linked Event</label>
                        <select name="event_id" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                            <option value="">Select your event</option>
                            @foreach (($events ?? collect()) as $event)
                                <option value="{{ $event->id }}" @selected((string) old('event_id', $product?->event_id) === (string) $event->id)>
                                    {{ $event->title }} ({{ optional($event->start_at)->format('d M Y H:i') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Ticket Code Prefix</label>
                        <input name="ticket_code_prefix" value="{{ old('ticket_code_prefix', $product?->ticket_code_prefix ?? 'GTB') }}" maxlength="20" placeholder="e.g. VIP" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Group Size (optional)</label>
                        <input type="number" min="2" max="1000" name="ticket_group_size" value="{{ old('ticket_group_size', $product?->ticket_group_size) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        <p class="mt-1 text-xs text-[#9f8f67]">Set for group tickets (e.g. 5 pax pass).</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Max Per Order</label>
                        <input type="number" min="1" max="1000" name="ticket_max_per_order" value="{{ old('ticket_max_per_order', $product?->ticket_max_per_order ?? 10) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Price (Ksh)</label>
                    <input type="number" min="1" name="price" required value="{{ old('price', $product?->price) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Stock</label>
                    <input type="number" min="0" name="stock" required value="{{ old('stock', $product?->stock ?? 0) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-[#D8C79C]">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true)) class="accent-[#D4AF37]">
                        Active listing
                    </label>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Main Product Image</label>
                    <input type="file" name="main_image" accept="image/*" class="block w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">
                    @if($product?->image_path)
                        <p class="mt-1 text-xs text-[#9f8f67]">Current: {{ $product->image_path }}</p>
                    @endif
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Gallery Images (optional)</label>
                    <input type="file" name="gallery_images[]" multiple accept="image/*" class="block w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">
                    @if(!empty($product?->other_images))
                        <p class="mt-1 text-xs text-[#9f8f67]">Current gallery images: {{ count($product->other_images) }}</p>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3" x-show="type === 'digital' || type === 'both'" x-cloak>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Digital Product File</label>
                    <input type="file" name="digital_file" class="block w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">
                    @if($product?->digital_file_name)
                        <p class="mt-1 text-xs text-[#9f8f67]">Current file: {{ $product->digital_file_name }}</p>
                    @endif
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Download Limit</label>
                    <input type="number" min="1" max="1000" name="download_limit" value="{{ old('download_limit', $product?->download_limit ?? 10) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Download Expiry (Hours)</label>
                    <input type="number" min="1" max="4320" name="download_expiry_hours" value="{{ old('download_expiry_hours', $product?->download_expiry_hours ?? 72) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
            </div>

            <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-4 space-y-3">
                <label class="block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Variations (optional)</label>
                <p class="text-xs text-[#9f8f67]">Set a variation title and comma-separated items. Example: Title = Size, Items = S,M,L,XL</p>
                @php
                    $variationOptions = old('variation_titles')
                        ? collect(old('variation_titles'))->map(function ($title, $idx) {
                            return [
                                'title' => $title,
                                'items' => old('variation_items')[$idx] ?? '',
                            ];
                        })->all()
                        : collect($product?->variation_options ?? [])->map(function ($option) {
                            return [
                                'title' => $option['title'] ?? '',
                                'items' => implode(',', (array) ($option['items'] ?? [])),
                            ];
                        })->all();
                @endphp
                @for($i = 0; $i < max(3, count($variationOptions)); $i++)
                    <div class="grid gap-3 md:grid-cols-2">
                        <input name="variation_titles[]" value="{{ $variationOptions[$i]['title'] ?? '' }}" placeholder="Variation title e.g. Size" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        <input name="variation_items[]" value="{{ $variationOptions[$i]['items'] ?? '' }}" placeholder="Items e.g. XL,XXL" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                    </div>
                @endfor
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Description (optional)</label>
                <textarea name="description" rows="5" class="w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">{{ old('description', $product?->description) }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">{{ $product ? 'Update Product' : 'Create Product' }}</button>
                <a href="{{ route('vendor.products') }}" class="lux-btn-secondary rounded-lg px-5 py-2 text-sm">Cancel</a>
            </div>
        </form>
    </div>
</section>
@endsection
