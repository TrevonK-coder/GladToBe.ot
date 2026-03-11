@extends('layouts.app')

@section('title', $product['name'] . ' | GTB Shop')

@section('content')
@php
    $discount = (int) round((($product['old_price'] - $product['price']) / $product['old_price']) * 100);
@endphp

<section
    class="mx-auto w-[95%] max-w-7xl py-10"
    x-data="{
        activeImage: '{{ $product['gallery'][0] }}',
        selectedVariations: {},
        inWishlist: {{ $inWishlist ? 'true' : 'false' }},
        heartActive: false,
        async addToCart(slug, quantity = 1) {
            try {
                const response = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ slug, quantity, selected_variations: this.selectedVariations })
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (data?.success) {
                    window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.count } }));
                    window.dispatchEvent(new CustomEvent('cart-toast', { detail: { message: '{{ $product['name'] }} added to cart' } }));
                }
            } catch (error) {
                console.error('Failed to add to cart', error);
            }
        },
        async toggleWishlist(slug) {
            try {
                const response = await fetch('{{ route('wishlist.toggle') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ slug })
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (data?.success) {
                    this.inWishlist = data.in_wishlist;
                    this.heartActive = true;
                    setTimeout(() => {
                        this.heartActive = false;
                    }, 280);

                    window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: { count: data.count } }));
                    window.dispatchEvent(new CustomEvent('wishlist-toast', { detail: { message: data.in_wishlist ? '{{ $product['name'] }} saved to wishlist' : '{{ $product['name'] }} removed from wishlist' } }));
                }
            } catch (error) {
                console.error('Failed to toggle wishlist', error);
            }
        }
    }"
>
    <div class="mb-4 text-sm text-[#B8A77D]">
        <a href="{{ route('home') }}" class="transition hover:text-[#EFD792]">Home</a>
        <span class="px-2">/</span>
        <a href="{{ route('shop') }}" class="transition hover:text-[#EFD792]">Shop</a>
        <span class="px-2">/</span>
        <span class="text-[#E9D59E]">{{ $product['name'] }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-4 lg:col-span-7">
            <div class="overflow-hidden rounded-lg border border-[#2f2618] bg-[#121212]">
                <img :src="activeImage" alt="{{ $product['name'] }}" class="h-[420px] w-full object-contain md:h-[520px]">
            </div>

            <div class="mt-4 grid grid-cols-4 gap-3 md:grid-cols-5">
                @foreach ($product['gallery'] as $image)
                    <button @click="activeImage = '{{ $image }}'" class="overflow-hidden rounded-md border border-[#2f2618] bg-[#141414] transition hover:border-[#D4AF37]/40" :class="activeImage === '{{ $image }}' ? 'border-[#D4AF37]/60' : ''">
                        <img src="{{ $image }}" alt="{{ $product['name'] }} preview" class="h-20 w-full object-cover">
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-5 lg:col-span-5">
            <div class="rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-5">
                <p class="text-xs uppercase tracking-[0.2em] text-[#CDB880]">{{ $product['category'] }}</p>
                <h1 class="mt-2 text-4xl font-bold text-[#F9EFCF]">{{ $product['name'] }}</h1>
                <p class="mt-2 text-sm text-[#BCAA82]">
                    Sold by
                    @if (!empty($product['vendor_profile_url']))
                        <a href="{{ $product['vendor_profile_url'] }}" class="text-[#E4D29A] transition hover:text-[#F0DB9D]">{{ $product['vendor'] }}</a>
                    @else
                        <span class="text-[#E4D29A]">{{ $product['vendor'] }}</span>
                    @endif
                </p>

                <div class="mt-4 flex items-center gap-3 text-sm text-[#BCAA82]">
                    <span>★ {{ $product['rating'] }}</span>
                    <span>{{ $product['sold'] }} sold</span>
                    <span class="rounded-md bg-[#B22222] px-2 py-1 text-xs font-semibold text-white">-{{ $discount }}%</span>
                </div>

                <div class="mt-5 flex items-end gap-3">
                    <p class="text-3xl font-bold text-[#E8C968]">Ksh {{ number_format($product['price']) }}</p>
                    <p class="text-sm text-[#8f8263] line-through">Ksh {{ number_format($product['old_price']) }}</p>
                </div>

                <p class="mt-5 text-sm leading-relaxed text-[#C7B893]">{{ $product['description'] }}</p>

                @if(!empty($product['variation_options']))
                    <div class="mt-5 space-y-3 rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Variations</p>
                        @foreach ($product['variation_options'] as $option)
                            <div>
                                <label class="mb-1 block text-xs text-[#BCA97D]">{{ $option['title'] ?? 'Option' }}</label>
                                <select class="h-10 w-full rounded-md border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#E8D8AD]" x-model="selectedVariations['{{ $option['title'] ?? 'Option' }}']">
                                    <option value="">Select {{ $option['title'] ?? 'Option' }}</option>
                                    @foreach (($option['items'] ?? []) as $item)
                                        <option value="{{ $item }}">{{ $item }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if(($product['product_type'] ?? 'physical') !== 'physical')
                    <div class="mt-4 rounded-lg border border-[#2f2618] bg-[#111111] p-3 text-xs text-[#CDBB92]">
                        This product includes a digital file delivery after successful payment.
                    </div>
                @endif

                <ul class="mt-5 space-y-2 text-sm text-[#D7C79D]">
                    @foreach ($product['highlights'] as $item)
                        <li class="flex items-center gap-2"><span class="text-[#D4AF37]">•</span> {{ $item }}</li>
                    @endforeach
                </ul>

                <button @click.prevent="toggleWishlist('{{ $product['slug'] }}')" class="mt-5 inline-flex items-center gap-2 rounded-full border border-[#D4AF37]/40 bg-[#13100a] px-4 py-2 text-sm text-[#E8D39B] transition hover:border-[#B22222]" :class="heartActive ? 'heart-pop' : ''">
                    <span x-show="heartActive" class="heart-ring"></span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" :class="inWishlist ? 'text-[#B22222]' : 'text-[#E8D39B]'">
                        <path d="m12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z" stroke="currentColor" stroke-width="1.7" :fill="inWishlist ? 'currentColor' : 'none'" />
                    </svg>
                    <span x-text="inWishlist ? 'Saved in Wishlist' : 'Save to Wishlist'"></span>
                </button>

                <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button @click.prevent="addToCart('{{ $product['slug'] }}')" class="lux-btn-primary w-full">Add to Cart</button>

                    <form method="POST" action="{{ route('cart.add') }}">
                        @csrf
                        <input type="hidden" name="slug" value="{{ $product['slug'] }}">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="selected_variations_json" :value="JSON.stringify(selectedVariations)">
                        <input type="hidden" name="redirect" value="cart">
                        <button formaction="{{ route('cart.add') }}" class="lux-btn-secondary w-full">Buy Now</button>
                    </form>
                </div>
            </div>

            <div class="rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-5">
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Shipping & Returns</h2>
                <ul class="mt-3 space-y-2 text-sm text-[#BCAA82]">
                    <li>Estimated delivery: 2–5 business days</li>
                    <li>Cash/Card/Mobile Money supported</li>
                    <li>7-day return policy on eligible items</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="mt-10 rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-6">
        <h2 class="section-title">Customer Reviews</h2>
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @foreach ($product['reviews'] as $review)
                <article class="rounded-lg border border-[#2f2618] bg-[#121212] p-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-[#F3E7BD]">{{ $review['name'] }}</h3>
                        <span class="text-sm text-[#D7C58F]">★ {{ $review['rating'] }}</span>
                    </div>
                    <p class="mt-2 text-sm text-[#C2B084]">{{ $review['comment'] }}</p>
                    <p class="mt-3 text-xs text-[#8e7f5d]">{{ $review['date'] }}</p>
                </article>
            @endforeach
        </div>
    </div>

    <div class="mt-10">
        <div class="mb-5 flex items-end justify-between gap-4">
            <h2 class="section-title">Similar Products</h2>
            <a href="{{ route('shop') }}" class="text-sm font-medium text-[#E1C36B] transition hover:text-[#F2D993]">Back to Shop →</a>
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($similarProducts as $item)
                <article class="group overflow-hidden rounded-lg border border-[#2f2618] bg-[#0f0f0f] transition duration-300 hover:-translate-y-1 hover:border-[#D4AF37]/45">
                    <a href="{{ $item['url'] }}" class="block">
                        <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="h-40 w-full object-cover transition duration-500 group-hover:scale-105">
                        <div class="space-y-1 p-3">
                            <h3 class="line-clamp-2 min-h-[2.6rem] text-sm font-semibold text-[#F3E8C2]">{{ $item['name'] }}</h3>
                            @if (!empty($item['vendor_profile_url']))
                                <a href="{{ $item['vendor_profile_url'] }}" class="truncate text-[11px] text-[#BDAA7D] transition hover:text-[#E5CF92]">By {{ $item['vendor'] }}</a>
                            @else
                                <p class="truncate text-[11px] text-[#A99669]">By {{ $item['vendor'] }}</p>
                            @endif
                            <p class="text-sm font-bold text-[#E5C56A]">Ksh {{ number_format($item['price']) }}</p>
                            <p class="text-xs text-[#A99669]">★ {{ $item['rating'] }}</p>
                        </div>
                    </a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endsection