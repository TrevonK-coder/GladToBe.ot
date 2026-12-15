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
        mockup: @js($product['mockup_3d'] ?? null),
        show3d: false,
        loading3d: false,
        failed3d: false,
        side: 'front',
        spinning: true,
        viewer: null,
        async open3d() {
            this.show3d = true;
            if (this.viewer || this.loading3d) return;
            this.loading3d = true;
            this.failed3d = false;
            try {
                this.viewer = await window.gtbMount3d(this.$refs.stage, this.mockup);
            } catch (error) {
                console.error('3D viewer failed', error);
                this.failed3d = true;
            } finally {
                this.loading3d = false;
            }
        },
        close3d() {
            this.show3d = false;
        },
        turn(side) {
            this.side = side;
            this.spinning = false;
            this.viewer?.view(side);
        },
        toggleSpin() {
            this.spinning = this.viewer ? this.viewer.spin() : !this.spinning;
        },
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
                @if (!empty($product['mockup_3d']))
                    {{-- Interactive 3D mockup: three.js loads only when opened; photos stay underneath --}}
                    <div x-show="show3d" x-transition.opacity.duration.250ms x-cloak class="absolute inset-0 z-[5] overflow-hidden bg-[radial-gradient(120%_80%_at_50%_18%,#2B2129_0%,#151216_55%,#0B0A0C_100%)] md:rounded-3xl">
                        <div x-ref="stage" class="absolute inset-x-0 bottom-[4.5rem] top-[6.5rem] md:bottom-16 md:top-0" aria-label="3D view of {{ $product['name'] }}. Drag to turn, pinch or scroll to zoom."></div>
                        <div x-show="loading3d" class="absolute inset-0 grid place-items-center">
                            <div class="flex flex-col items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-[#BAAFA5]">
                                <span class="h-8 w-8 animate-spin rounded-full border-2 border-white/15 border-t-[#EA61A3]"></span>
                                Building your fit
                            </div>
                        </div>
                        <p x-show="failed3d" class="absolute inset-0 grid place-items-center px-8 text-center text-sm text-[#BAAFA5]">3D needs WebGL, which this browser has turned off. The photos are just behind.</p>
                        <div x-show="!loading3d && !failed3d" class="absolute inset-x-0 bottom-6 flex justify-center md:bottom-5">
                            <div class="flex items-center gap-1 rounded-full border border-white/10 bg-black/55 p-1 text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#F5F1EA] backdrop-blur">
                                <button type="button" @click="turn('front')" class="rounded-full px-3.5 py-2 transition" :class="side === 'front' && !spinning ? 'bg-[#F5F1EA] text-[#0B0A0C]' : 'hover:bg-white/10'">Front</button>
                                <button type="button" @click="turn('back')" class="rounded-full px-3.5 py-2 transition" :class="side === 'back' && !spinning ? 'bg-[#F5F1EA] text-[#0B0A0C]' : 'hover:bg-white/10'">Back</button>
                                <button type="button" @click="toggleSpin()" class="rounded-full px-3.5 py-2 transition" :class="spinning ? 'bg-[#EA61A3] text-[#0B0A0C]' : 'hover:bg-white/10'">Spin</button>
                            </div>
                        </div>
                        <p x-show="!loading3d && !failed3d" class="pointer-events-none absolute inset-x-0 bottom-[4.6rem] hidden text-center md:block text-[10px] font-bold uppercase tracking-[0.2em] text-white/45 md:bottom-[4.6rem]">Drag to turn · pinch to zoom</p>
                        <button type="button" @click="close3d()" class="absolute left-4 top-28 z-10 inline-flex h-10 items-center gap-2 rounded-full bg-black/55 px-4 text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#F5F1EA] backdrop-blur transition hover:bg-black/75 md:left-4 md:top-4" aria-label="Back to photos">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/></svg>
                            Photos
                        </button>
                    </div>

                    <button type="button" x-show="!show3d" @click="open3d()" @mouseenter.once="window.gtbPrefetch3d(mockup)" @touchstart.once.passive="window.gtbPrefetch3d(mockup)" class="spin3d-btn absolute bottom-10 left-4 z-10 inline-flex h-11 items-center gap-2 rounded-full bg-[#F5F1EA] pl-3 pr-4 text-[12px] font-extrabold uppercase tracking-[0.12em] text-[#0B0A0C] shadow-[0_12px_40px_rgba(0,0,0,0.45)] transition hover:bg-[#EA61A3] md:bottom-5 md:left-5">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 2.8 20 7.4v9.2l-8 4.6-8-4.6V7.4l8-4.6Z"/><path d="m4 7.4 8 4.6 8-4.6M12 12v9.2"/></svg>
                        Spin it in 3D
                    </button>
                @endif

                <div class="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-[#0B0A0C] to-transparent md:hidden"></div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#0B0A0C] to-transparent md:hidden"></div>

                @if (count($product['gallery']) > 1)
                    <div x-show="!show3d" class="absolute bottom-4 left-1/2 flex -translate-x-1/2 gap-1.5 md:hidden">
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
                    @if (!empty($product['mockup_3d']))
                        <button type="button" @click="open3d()" @mouseenter.once="window.gtbPrefetch3d(mockup)" class="flex aspect-square flex-col items-center justify-center gap-1 rounded-xl bg-[radial-gradient(circle_at_50%_30%,#2B2129,#151216)] text-[11px] font-extrabold uppercase tracking-[0.14em] text-[#F5F1EA] ring-1 transition" :class="show3d ? 'ring-[#EA61A3]' : 'ring-white/10 hover:ring-white/30'">
                            <svg class="h-6 w-6 text-[#EA61A3]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 2.8 20 7.4v9.2l-8 4.6-8-4.6V7.4l8-4.6Z"/><path d="m4 7.4 8 4.6 8-4.6M12 12v9.2"/></svg>
                            3D
                        </button>
                    @endif
                    @foreach ($product['gallery'] as $index => $image)
                        <button type="button" @click="close3d(); goTo({{ $index }})" class="aspect-square overflow-hidden rounded-xl ring-1 transition" :class="!show3d && activeIndex === {{ $index }} ? 'ring-[#EA61A3]' : 'ring-white/10 hover:ring-white/30'">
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
