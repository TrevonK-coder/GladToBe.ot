@extends('layouts.app')

@section('title', $product['name'] . ' | Glad To Be')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $product['description']), 155))
@section('meta_image', $product['image'] ?? asset('img/header1.png'))

@section('content')
@php
    $hasDiscount = ! empty($product['old_price']) && $product['old_price'] > $product['price'];
    $discount = $hasDiscount ? (int) round((($product['old_price'] - $product['price']) / $product['old_price']) * 100) : 0;
    $options = array_values(array_filter((array) ($product['variation_options'] ?? []), fn ($option) => ! empty($option['items'])));
    $optionTitles = array_map(fn ($option) => $option['title'] ?? 'Option', $options);
@endphp

<section
    class="mx-auto w-full max-w-7xl pb-28 md:w-[95%] md:py-8 lg:pb-10"
    x-data="{
        activeIndex: 0,
        gallery: @js(array_values($product['gallery'])),
        optionTitles: @js($optionTitles),
        selectedVariations: {},
        missing: [],
        inWishlist: {{ $inWishlist ? 'true' : 'false' }},
        heartActive: false,
        adding: false,
        productName: @js($product['name']),
        init() {
            this.missing = this.optionTitles.slice();
        },
        ready() {
            this.missing = this.optionTitles.filter((title) => !this.selectedVariations[title]);
            return this.missing.length === 0;
        },
        onScroll(event) {
            const el = event.target;
            this.activeIndex = Math.round(el.scrollLeft / el.clientWidth);
        },
        goTo(index) {
            this.activeIndex = index;
            const el = this.$refs.track;
            if (el) {
                el.scrollTo({ left: index * el.clientWidth, behavior: 'smooth' });
            }
        },
        async addToCart(slug, quantity = 1) {
            if (!this.ready()) {
                this.$refs.options && this.$refs.options.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            this.adding = true;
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
                    window.dispatchEvent(new CustomEvent('cart-toast', { detail: { message: `${this.productName} is in your bag` } }));
                }
            } catch (error) {
                console.error('Failed to add to cart', error);
            } finally {
                this.adding = false;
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
                    window.dispatchEvent(new CustomEvent('wishlist-toast', { detail: { message: data.in_wishlist ? `${this.productName} saved` : `${this.productName} removed from saved` } }));
                }
            } catch (error) {
                console.error('Failed to toggle wishlist', error);
            }
        }
    }"
>
    <nav class="mb-4 hidden text-sm text-[#A59A90] md:block" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="transition hover:text-[#F5F1EA]">Home</a>
        <span class="px-2">/</span>
        <a href="{{ route('shop') }}" class="transition hover:text-[#F5F1EA]">Shop</a>
        <span class="px-2">/</span>
        <span class="text-[#D1C3B6]">{{ $product['name'] }}</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-12 lg:gap-10">
        {{-- Gallery: full-bleed swipe on phones, thumbs on desktop --}}
        <div class="lg:col-span-7">
            <div class="relative -mt-24 md:mt-0">
                <div x-ref="track" @scroll.debounce.60ms="onScroll($event)" class="no-scrollbar flex snap-x snap-mandatory overflow-x-auto md:rounded-3xl">
                    @foreach ($product['gallery'] as $index => $image)
                        <div class="relative aspect-[4/5] w-full shrink-0 snap-center bg-[#151216] md:aspect-[5/6]">
                            <img src="{{ $image }}" alt="{{ $product['name'] }}{{ $index > 0 ? ' view ' . ($index + 1) : '' }}" class="h-full w-full object-cover" @if ($index > 0) loading="lazy" @endif>
                        </div>
                    @endforeach
                </div>
                <div class="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-[#0B0A0C] to-transparent md:hidden"></div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#0B0A0C] to-transparent md:hidden"></div>

                @if (count($product['gallery']) > 1)
                    <div class="absolute bottom-4 left-1/2 flex -translate-x-1/2 gap-1.5 md:hidden">
                        @foreach ($product['gallery'] as $index => $image)
                            <button type="button" @click="goTo({{ $index }})" class="h-1.5 rounded-full transition-all" :class="activeIndex === {{ $index }} ? 'w-6 bg-[#F5F1EA]' : 'w-1.5 bg-white/40'" aria-label="Show image {{ $index + 1 }}"></button>
                        @endforeach
                    </div>
                @endif

                <button @click.prevent="toggleWishlist('{{ $product['slug'] }}')" class="absolute right-4 top-28 inline-flex h-11 w-11 items-center justify-center rounded-full bg-black/45 backdrop-blur md:top-4" :class="heartActive ? 'heart-pop' : ''" aria-label="Save">
                    <span x-show="heartActive" class="heart-ring"></span>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" :class="inWishlist ? 'text-[#EA61A3]' : 'text-[#F5F1EA]'">
                        <path d="m12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z" stroke="currentColor" stroke-width="1.7" :fill="inWishlist ? 'currentColor' : 'none'" />
                    </svg>
                </button>
            </div>

            @if (count($product['gallery']) > 1)
                <div class="mt-3 hidden grid-cols-5 gap-3 md:grid">
                    @foreach ($product['gallery'] as $index => $image)
                        <button type="button" @click="goTo({{ $index }})" class="aspect-square overflow-hidden rounded-xl ring-1 transition" :class="activeIndex === {{ $index }} ? 'ring-[#EA61A3]' : 'ring-white/10 hover:ring-white/30'">
                            <img src="{{ $image }}" alt="" class="h-full w-full object-cover" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Details --}}
        <div class="px-4 md:px-0 lg:col-span-5">
            <div class="lg:sticky lg:top-28">
                <p class="kicker">{{ $product['category'] ?: 'Glad To Be' }}</p>
                <h1 class="poster mt-2 text-[2.6rem] text-[#F5F1EA] md:text-6xl">{{ $product['name'] }}</h1>
                <p class="mt-2 text-sm text-[#A99E95]">
                    by
                    @if (!empty($product['vendor_profile_url']))
                        <a href="{{ $product['vendor_profile_url'] }}" class="font-semibold text-[#F5F1EA] underline decoration-[#EA61A3]/60 underline-offset-4">{{ $product['vendor'] }}</a>
                    @else
                        <span class="font-semibold text-[#F5F1EA]">{{ $product['vendor'] }}</span>
                    @endif
                </p>

                <div class="mt-4 flex items-baseline gap-3">
                    <p class="text-3xl font-extrabold text-[#F191C0]">Ksh {{ number_format($product['price']) }}</p>
                    @if ($hasDiscount)
                        <p class="text-sm text-[#807772] line-through">Ksh {{ number_format($product['old_price']) }}</p>
                        <span class="rounded-full bg-[#EA61A3] px-2 py-0.5 text-xs font-extrabold text-[#0B0A0C]">-{{ $discount }}%</span>
                    @endif
                    @if (($product['sold'] ?? 0) > 0)
                        <span class="ml-auto text-xs text-[#8B807B]">{{ $product['sold'] }} sold</span>
                    @endif
                </div>

                @if (!empty($options))
                    <div x-ref="options" class="mt-6 space-y-5">
                        @foreach ($options as $option)
                            @php $title = $option['title'] ?? 'Option'; @endphp
                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#BAAFA5]">{{ $title }}</p>
                                    <p x-show="missing.includes(@js($title))" class="text-xs font-semibold text-[#F191C0]">Pick one</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (($option['items'] ?? []) as $item)
                                        <button type="button"
                                            @click="selectedVariations[@js($title)] = @js($item); missing = missing.filter((t) => t !== @js($title))"
                                            class="min-w-[3.25rem] rounded-full border px-4 py-2.5 text-sm font-bold transition"
                                            :class="selectedVariations[@js($title)] === @js($item) ? 'border-[#F5F1EA] bg-[#F5F1EA] text-[#0B0A0C]' : 'border-white/15 text-[#EDE7E2] hover:border-white/40'"
                                        >{{ $item }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-6 hidden gap-3 lg:grid lg:grid-cols-2">
                    <button @click.prevent="addToCart('{{ $product['slug'] }}')" class="lux-btn-primary w-full" :disabled="adding" x-text="adding ? 'Adding…' : 'Add to bag'"></button>
                    <form method="POST" action="{{ route('cart.add') }}" @submit="if (!ready()) { $event.preventDefault(); }">
                        @csrf
                        <input type="hidden" name="slug" value="{{ $product['slug'] }}">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="selected_variations_json" :value="JSON.stringify(selectedVariations)">
                        <input type="hidden" name="redirect" value="cart">
                        <button class="lux-btn-secondary w-full">Buy now</button>
                    </form>
                </div>

                <p class="mt-6 text-[15px] leading-relaxed text-[#CFC6BE]">{{ $product['description'] }}</p>

                @if(($product['product_type'] ?? 'physical') !== 'physical')
                    <div class="mt-4 rounded-2xl border border-white/10 bg-[#151216] p-3 text-xs text-[#BAAFA5]">
                        This item includes a digital delivery after successful payment.
                    </div>
                @endif

                @if (!empty($product['highlights']))
                    <ul class="mt-5 flex flex-wrap gap-2 text-xs text-[#C4B9B0]">
                        @foreach ($product['highlights'] as $item)
                            <li class="rounded-full border border-white/10 px-3 py-1.5">{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif

                <details class="group mt-6 border-t border-white/10 pt-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-bold uppercase tracking-[0.16em] text-[#F5F1EA]">
                        Delivery &amp; returns
                        <span class="text-[#EA61A3] transition group-open:rotate-45">+</span>
                    </summary>
                    <ul class="mt-3 space-y-2 text-sm text-[#A99E95]">
                        <li>Estimated delivery: 2–5 business days</li>
                        <li>Pay with M-Pesa or card at checkout</li>
                        <li>7-day return policy on eligible items</li>
                    </ul>
                </details>

                @if (!empty($product['reviews']))
                    <details class="group mt-2 border-t border-white/10 pt-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-bold uppercase tracking-[0.16em] text-[#F5F1EA]">
                            Reviews ({{ count($product['reviews']) }})
                            <span class="text-[#EA61A3] transition group-open:rotate-45">+</span>
                        </summary>
                        <div class="mt-3 space-y-3">
                            @foreach ($product['reviews'] as $review)
                                <article class="rounded-2xl border border-white/10 bg-[#151216] p-4">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-sm font-semibold text-[#E1D7CF]">{{ $review['name'] }}</h3>
                                        <span class="text-xs text-[#C0B2A6]">★ {{ $review['rating'] }}</span>
                                    </div>
                                    <p class="mt-2 text-sm text-[#AEA298]">{{ $review['comment'] }}</p>
                                </article>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </div>
    </div>

    @if (!empty($similarProducts))
        <div class="mt-14 px-4 md:px-0">
            <div class="mb-5 flex items-end justify-between gap-4">
                <h2 class="section-title">Wear it with</h2>
                <a href="{{ route('shop') }}" class="text-sm font-semibold text-[#F191C0]">Shop all →</a>
            </div>

            <div class="no-scrollbar -mx-4 flex snap-x gap-3 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-4 md:gap-5 md:px-0">
                @foreach ($similarProducts as $item)
                    <a href="{{ $item['url'] }}" class="group w-[44vw] shrink-0 snap-start md:w-auto">
                        <div class="aspect-[4/5] overflow-hidden rounded-2xl bg-[#151216]">
                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        </div>
                        <p class="mt-2 truncate text-[11px] font-semibold uppercase tracking-[0.14em] text-[#8B807B]">{{ $item['vendor'] }}</p>
                        <p class="line-clamp-1 text-sm font-semibold text-[#F5F1EA]">{{ $item['name'] }}</p>
                        <p class="text-sm font-extrabold text-[#F191C0]">Ksh {{ number_format($item['price']) }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Phone: sticky buy bar sits just above the tab bar --}}
    <div class="fixed inset-x-0 bottom-[calc(3.9rem+env(safe-area-inset-bottom))] z-40 px-3 pb-2 lg:hidden">
        <div class="mx-auto flex max-w-md items-center gap-3 rounded-2xl border border-white/10 bg-[#151216]/95 p-2 pl-4 shadow-[0_18px_50px_rgba(0,0,0,0.6)] backdrop-blur-xl">
            <div class="min-w-0">
                <p class="truncate text-[11px] font-semibold uppercase tracking-[0.14em] text-[#8B807B]" x-text="Object.values(selectedVariations).length ? Object.values(selectedVariations).join(' · ') : productName"></p>
                <p class="text-base font-extrabold text-[#F5F1EA]">Ksh {{ number_format($product['price']) }}</p>
            </div>
            <button @click.prevent="addToCart('{{ $product['slug'] }}')" class="lux-btn-primary ml-auto h-12 shrink-0 px-6 text-sm" :disabled="adding" x-text="adding ? 'Adding…' : (missing.length ? 'Pick a ' + missing[0].toLowerCase() : 'Add to bag')"></button>
        </div>
    </div>
</section>
@endsection
