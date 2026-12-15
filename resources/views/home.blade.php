@extends('layouts.app')

@section('title', 'Glad To Be | Wear Your Rebellion. Merch, Drops & Events')
@section('meta_description', 'Glad To Be (GTB) is the home of Glad To Be Free tees, hoodies and drops from Nairobi, plus merch and event tickets from the independent creators around us.')
@section('meta_keywords', 'underground music marketplace, artist merchandise marketplace, streetwear marketplace, independent music events, creator ecommerce platform, GTB Glad To Be')
@section('meta_image', asset('img/header1.jpg'))
@section('structured_data')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'GTB (Glad To Be)',
    'url' => url('/'),
    'description' => 'A multi-vendor ecommerce marketplace centered around underground music culture, artist merchandise, and event commerce.',
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => url('/shop') . '?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endsection

@section('content')
@php
    $allProducts = \App\Support\MarketplaceCatalog::allProducts();
    $featuredProducts = collect($allProducts)
        ->filter(fn ($product) => ($product['product_type'] ?? 'physical') !== 'event_ticket')
        ->sortByDesc(fn ($product) => [(int) ($product['sold'] ?? 0), (int) ($product['vendor_product_id'] ?? 0)])
        ->take(10)
        ->map(fn ($product) => [...$product, 'url' => route('product.show', ['slug' => $product['slug']])])
        ->values()
        ->all();

    $productCategories = collect($allProducts)
        ->pluck('category')
        ->map(fn ($name) => trim((string) $name))
        ->filter()
        ->unique()
        ->values()
        ->all();

    $vendors = collect($homeVendors ?? [])->take(6)->all();

    $heroSlides = [
        [
            'kicker' => 'Glad To Be · Nairobi',
            'lines' => ['Glad', 'To Be', 'Free.'],
            'sub' => 'Tees, hoodies and drops made for people who move how they want.',
            'phone' => asset('img/gtb6.webp'),
            'desk' => asset('img/header1.webp'),
        ],
        [
            'kicker' => 'The crew collection',
            'lines' => ['Live', 'Inspired.'],
            'sub' => 'Loud colour, heavy cotton, the GB monogram on the back.',
            'phone' => asset('img/gtb3.webp'),
            'desk' => asset('img/header2.webp'),
        ],
        [
            'kicker' => 'New season',
            'lines' => ['Wear Your', 'Rebellion.'],
            'sub' => 'Pieces from the studio, and from the creators and events around it.',
            'phone' => asset('img/gtbimg3.webp'),
            'desk' => asset('img/header3.webp'),
        ],
    ];

    $lookbook = [
        ['image' => asset('img/gtbimg3.webp'), 'title' => 'Free', 'note' => 'Black tee, gold print'],
        ['image' => asset('img/gtb5.webp'), 'title' => 'Script', 'note' => 'Red crew, blackletter'],
        ['image' => asset('img/gtb4.webp'), 'title' => 'Monogram', 'note' => 'Royal blue, GB on the back'],
        ['image' => asset('img/gtb6.webp'), 'title' => 'Rebellion', 'note' => 'White tee, green print'],
    ];
@endphp

{{-- HERO: full-bleed, cross-fading stills with a slow push-in --}}
<section id="about" class="relative -mt-24 h-[100svh] min-h-[600px] w-full overflow-hidden bg-[#0B0A0C]"
    x-data="{
        current: 0,
        total: {{ count($heroSlides) }},
        timer: null,
        startX: 0,
        start() { this.stop(); this.timer = setInterval(() => this.next(), 6500); },
        stop() { if (this.timer) { clearInterval(this.timer); } },
        next() { this.current = (this.current + 1) % this.total; },
        prev() { this.current = (this.current - 1 + this.total) % this.total; },
        go(i) { this.current = i; this.start(); },
        touchEnd(e) {
            const d = this.startX - e.changedTouches[0].screenX;
            if (Math.abs(d) > 60) { d > 0 ? this.next() : this.prev(); this.start(); }
        }
    }"
    x-init="start()"
    @touchstart.passive="startX = $event.changedTouches[0].screenX"
    @touchend.passive="touchEnd($event)"
>
    @foreach ($heroSlides as $index => $slide)
        <div class="grain absolute inset-0 transition-opacity duration-[1200ms] ease-out"
            :class="current === {{ $index }} ? 'opacity-100' : 'opacity-0'"
            @if ($index > 0) style="opacity:0" @endif
            aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
            <template x-if="current === {{ $index }}">
                <picture class="absolute inset-0 block">
                    <source media="(min-width: 768px)" srcset="{{ $slide['desk'] }}">
                    <img src="{{ $slide['phone'] }}" alt="" class="kenburns h-full w-full object-cover object-[50%_30%] md:object-[70%_center]" @if ($index === 0) fetchpriority="high" @endif>
                </picture>
            </template>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0B0A0C] via-[#0B0A0C66] to-[#0B0A0C33] md:bg-gradient-to-r md:from-[#0B0A0Cf2] md:via-[#0B0A0C99] md:to-transparent"></div>

            <div class="relative z-10 flex h-full items-end px-5 pb-32 md:items-center md:px-14 md:pb-0">
                <div class="max-w-2xl" x-show="current === {{ $index }}" x-transition:enter="transition duration-700 delay-200" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
                    <p class="kicker">{{ $slide['kicker'] }}</p>
                    <h1 class="poster mt-3 text-[clamp(4rem,19vw,9.5rem)] text-[#F5F1EA] drop-shadow-[0_6px_30px_rgba(0,0,0,0.55)]">
                        @foreach ($slide['lines'] as $lineIndex => $line)
                            <span class="block {{ $lineIndex === count($slide['lines']) - 1 ? 'text-[#EA61A3]' : '' }}">{{ $line }}</span>
                        @endforeach
                    </h1>
                    <p class="mt-4 max-w-md text-[15px] leading-relaxed text-[#E2D9D2] md:text-lg">{{ $slide['sub'] }}</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('shop') }}" class="lux-btn-primary h-12 px-7">Shop the drop</a>
                        <a href="{{ route('events.index') }}" class="lux-btn-secondary h-12 border-white/25 bg-black/30 px-6 backdrop-blur">Events</a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="absolute bottom-[5.5rem] right-5 z-20 flex items-center gap-2 md:bottom-8 md:left-14 md:right-auto">
        @foreach ($heroSlides as $index => $slide)
            <button type="button" @click="go({{ $index }})" class="relative h-1 overflow-hidden rounded-full bg-white/25 transition-all duration-500" :class="current === {{ $index }} ? 'w-12' : 'w-5'" aria-label="Show slide {{ $index + 1 }}">
                <span class="absolute inset-y-0 left-0 bg-[#F5F1EA]" :class="current === {{ $index }} ? 'w-full transition-[width] duration-[6500ms] ease-linear' : 'w-0'"></span>
            </button>
        @endforeach
    </div>
    <p class="absolute bottom-9 right-5 z-20 hidden text-[11px] font-bold uppercase tracking-[0.3em] text-white/60 md:block md:right-14">Scroll ↓</p>
</section>

{{-- Ticker --}}
<div class="relative z-10 -mt-px overflow-hidden border-y border-white/10 bg-[#EA61A3] py-2.5 text-[#0B0A0C]" aria-hidden="true">
    <div class="infinite-scroll-track flex w-max gap-8 whitespace-nowrap">
        @for ($i = 0; $i < 2; $i++)
            @foreach (['Glad To Be Free', 'Live Inspired', 'Wear Your Rebellion', 'Live Free', 'Made in Nairobi'] as $word)
                <span class="poster text-xl">{{ $word }}</span>
                <span class="text-xl">✦</span>
            @endforeach
        @endfor
    </div>
</div>

{{-- The drop: real products from the catalog --}}
<section id="deals" class="reveal mx-auto mt-14 w-full max-w-7xl md:w-[95%]">
    <div class="mb-5 flex items-end justify-between gap-4 px-4 md:px-0">
        <div>
            <p class="kicker">In the shop now</p>
            <h2 class="section-title mt-2">The Drop</h2>
        </div>
        <a href="{{ route('shop') }}" class="shrink-0 text-sm font-bold text-[#F191C0]">Shop all →</a>
    </div>

    @if (count($featuredProducts) > 0)
        <div class="no-scrollbar flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 md:gap-5 md:px-0">
            @foreach ($featuredProducts as $product)
                <a href="{{ $product['url'] }}" class="group w-[68vw] max-w-[300px] shrink-0 snap-start md:w-[280px]">
                    <div class="relative aspect-[4/5] overflow-hidden rounded-2xl bg-[#151216]">
                        <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent p-3 pt-12">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/70">{{ $product['vendor'] }}</p>
                            <p class="mt-0.5 line-clamp-2 text-base font-bold leading-tight text-white">{{ $product['name'] }}</p>
                        </div>
                    </div>
                    <p class="mt-2 px-0.5 text-[15px] font-extrabold text-[#F191C0]">Ksh {{ number_format($product['price']) }}</p>
                </a>
            @endforeach
        </div>
    @else
        <div class="mx-4 rounded-3xl border border-white/10 bg-[#121014] p-8 text-center md:mx-0">
            <p class="poster text-3xl text-[#F5F1EA]">The next drop is loading</p>
            <p class="mt-2 text-sm text-[#A89C91]">Join the list below and you'll hear first.</p>
        </div>
    @endif
</section>

{{-- Categories as chips (no stock photos) --}}
@if (count($productCategories) > 0)
    <section id="categories" class="reveal mx-auto mt-10 w-full max-w-7xl md:w-[95%]">
        <div class="no-scrollbar flex gap-2 overflow-x-auto px-4 md:flex-wrap md:px-0">
            @foreach ($productCategories as $category)
                <a href="{{ route('shop') }}?categories={{ urlencode($category) }}" class="shrink-0 rounded-full border border-white/15 px-5 py-2.5 text-sm font-bold text-[#EDE7E2] transition hover:border-[#EA61A3] hover:text-[#F191C0]">{{ $category }}</a>
            @endforeach
        </div>
    </section>
@endif

{{-- Lookbook --}}
<section class="reveal mx-auto mt-16 w-[92%] max-w-7xl">
    <div class="mb-5 flex items-end justify-between gap-4">
        <div>
            <p class="kicker">Lookbook</p>
            <h2 class="section-title mt-2">Shot in Nairobi</h2>
        </div>
        <span class="blackletter hidden text-4xl text-[#EA61A3] md:block">Glad To Be</span>
    </div>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
        @foreach ($lookbook as $index => $look)
            <a href="{{ route('shop') }}" class="group relative block overflow-hidden rounded-2xl">
                <img src="{{ $look['image'] }}" alt="Glad To Be {{ $look['title'] }} look" loading="lazy" class="aspect-[3/4] h-full w-full object-cover transition duration-[1200ms] group-hover:scale-105">
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-3 md:p-4">
                    <p class="poster text-3xl text-white md:text-4xl">{{ $look['title'] }}</p>
                    <p class="text-xs text-white/75">{{ $look['note'] }}</p>
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- Events --}}
<section class="reveal mx-auto mt-16 w-[92%] max-w-7xl">
    <a href="{{ route('events.index') }}" class="group relative block overflow-hidden rounded-3xl border border-white/10">
        <img src="{{ asset('img/gtb3.webp') }}" alt="" loading="lazy" class="h-[22rem] w-full object-cover object-[50%_35%] transition duration-[1500ms] group-hover:scale-105 md:h-[26rem]">
        <div class="absolute inset-0 bg-gradient-to-t from-[#0B0A0C] via-[#0B0A0C99] to-transparent md:bg-gradient-to-r"></div>
        <div class="absolute inset-x-0 bottom-0 p-5 md:inset-y-0 md:flex md:max-w-lg md:flex-col md:justify-center md:p-10">
            <p class="kicker">Tickets</p>
            <p class="poster mt-2 text-5xl text-white md:text-6xl">Pull up.</p>
            <p class="mt-2 max-w-sm text-sm text-[#E2D9D2]">Shows, pop-ups and listening sessions from the scene. Buy the ticket here, show the QR at the door.</p>
            <span class="lux-btn-primary mt-5 self-start">See events</span>
        </div>
    </a>
</section>

{{-- Creators --}}
@if (count($vendors) > 0)
    <section id="vendors" class="reveal mx-auto mt-16 w-full max-w-7xl md:w-[95%]">
        <div class="mb-5 flex items-end justify-between gap-4 px-4 md:px-0">
            <div>
                <p class="kicker">Stores</p>
                <h2 class="section-title mt-2">On Glad To Be</h2>
            </div>
            <a href="{{ route('vendors.index') }}" class="shrink-0 text-sm font-bold text-[#F191C0]">All stores →</a>
        </div>
        <div class="no-scrollbar flex snap-x gap-3 overflow-x-auto px-4 md:grid md:grid-cols-3 md:gap-5 md:px-0">
            @foreach ($vendors as $vendor)
                <a href="{{ $vendor['profile_url'] ?? route('shop') }}" class="group w-[78vw] max-w-[340px] shrink-0 snap-start overflow-hidden rounded-3xl border border-white/10 bg-[#121014] md:w-auto md:max-w-none">
                    <div class="relative h-36 overflow-hidden">
                        <img src="{{ $vendor['image'] }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#121014] to-transparent"></div>
                    </div>
                    <div class="-mt-8 flex items-end gap-3 px-4">
                        <img src="{{ $vendor['logo'] }}" alt="" class="relative h-14 w-14 rounded-2xl border-2 border-[#121014] object-cover">
                        <div class="min-w-0 pb-1">
                            <p class="truncate text-base font-bold text-[#F5F1EA]">{{ $vendor['name'] }}</p>
                            <p class="text-xs text-[#8B807B]">{{ $vendor['products'] }} {{ \Illuminate\Support\Str::plural('piece', $vendor['products']) }}</p>
                        </div>
                    </div>
                    <p class="line-clamp-2 px-4 pb-4 pt-3 text-sm text-[#A99E95]">{{ $vendor['description'] }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- Sell --}}
<section class="reveal mx-auto mt-16 w-[92%] max-w-7xl">
    <div class="relative overflow-hidden rounded-3xl bg-[#EA61A3] p-6 text-[#0B0A0C] md:p-12">
        <span class="blackletter pointer-events-none absolute -right-4 -top-6 text-[9rem] leading-none text-black/10 md:text-[14rem]">GB</span>
        <p class="text-[11px] font-extrabold uppercase tracking-[0.32em]">For creators</p>
        <h2 class="poster mt-2 max-w-xl text-5xl md:text-7xl">Sell your merch here.</h2>
        <p class="mt-3 max-w-lg text-[15px] font-medium">Open a store, list tees or tickets, get paid to M-Pesa. Glad To Be handles the storefront and checkout.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('vendor.register') }}" class="inline-flex h-12 items-center rounded-full bg-[#0B0A0C] px-7 text-sm font-bold text-[#F5F1EA] transition hover:bg-black">Open a store</a>
            <a href="{{ route('houses') }}" class="inline-flex h-12 items-center rounded-full border-2 border-[#0B0A0C] px-7 text-sm font-bold text-[#0B0A0C] transition hover:bg-[#0B0A0C] hover:text-[#F5F1EA]">Meet the houses</a>
        </div>
    </div>
</section>

<section class="reveal mx-auto mt-16 w-[92%] max-w-5xl" id="newsletter">
    <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-[#121014] p-6 md:p-10">
        <p class="kicker text-center">The list</p>
        <h2 class="poster mt-2 text-center text-5xl text-white md:text-6xl">First on every drop</h2>
        <p class="mx-auto mt-3 max-w-2xl text-center text-[#A99E95]">New pieces, restocks and event tickets land in your inbox before they hit the feed.</p>

        <div class="relative" x-data="{
            email: '',
            showPopup: false,
            popupTitle: '',
            popupMessage: '',
            popupError: false,
            submitting: false,
            async subscribe() {
                if (!this.email) {
                    return;
                }

                this.submitting = true;

                try {
                    const response = await fetch('{{ route('newsletter.subscribe') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ email: this.email }),
                    });

                    const data = await response.json();

                    if (!response.ok || !data?.success) {
                        throw new Error(data?.message || 'Subscription failed. Please try again.');
                    }

                    this.popupError = false;
                    this.popupTitle = 'You are in';
                    this.popupMessage = data?.message || 'Thanks for subscribing to GTB updates.';
                    this.showPopup = true;
                    this.email = '';
                } catch (error) {
                    this.popupError = true;
                    this.popupTitle = 'Subscription failed';
                    this.popupMessage = error?.message || 'Unable to subscribe right now. Please try again shortly.';
                    this.showPopup = true;
                } finally {
                    this.submitting = false;
                }
            }
        }">
            <form class="mx-auto mt-8 flex max-w-2xl flex-col gap-3 sm:flex-row" @submit.prevent="subscribe">
                <input x-model="email" type="email" required placeholder="Enter your email" class="h-12 w-full rounded-full border sm:flex-1 border-[#E74F98]/45 bg-[#0a0a0a] px-5 text-sm text-[#E1D7CF] placeholder:text-[#887D78] focus:border-[#B22222] focus:outline-none">
                <button class="lux-btn-primary h-12 px-8" type="submit" :disabled="submitting" x-text="submitting ? 'Subscribing...' : 'Subscribe'"></button>
            </form>

            <div
                x-show="showPopup"
                x-transition.opacity.duration.200ms
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 px-4"
                @click.self="showPopup = false"
                style="display: none;"
            >
                <div class="w-full max-w-md rounded-xl border p-6 text-center shadow-2xl" :class="popupError ? 'border-[#B22222]/45 bg-[#170e0e]' : 'border-[#E74F98]/45 bg-[#111111]'">
                    <h3 class="text-xl font-bold" :class="popupError ? 'text-[#F2B9B9]' : 'text-[#E2D9D2]'" x-text="popupTitle"></h3>
                    <p class="mt-2 text-sm" :class="popupError ? 'text-[#D9A9A9]' : 'text-[#B4AAA1]'" x-text="popupMessage"></p>
                    <button class="lux-btn-primary mt-5 px-6 py-2" @click="showPopup = false">Close</button>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
