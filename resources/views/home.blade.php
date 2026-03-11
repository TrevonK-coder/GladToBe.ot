@extends('layouts.app')

@section('title', 'GTB (Glad To Be) | Underground Music Marketplace, Artist Merch & Event Tickets')
@section('meta_description', 'GTB (Glad To Be) is a multi-vendor marketplace for underground music culture: artist merchandise, streetwear, collectibles, music products, and independent event tickets.')
@section('meta_keywords', 'underground music marketplace, artist merchandise marketplace, streetwear marketplace, independent music events, creator ecommerce platform, GTB Glad To Be')
@section('meta_image', asset('img/header1.png'))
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
    $featuredProducts = [
        ['name' => 'Aurora Smart Chrono', 'price' => 'Ksh 39,999', 'image' => asset('img/gtb3.webp'), 'rating' => 4.9, 'vendor' => 'Nova Time'],
        ['name' => 'Velvet Luxe Jacket', 'price' => 'Ksh 24,500', 'image' => asset('img/gtb4.webp'), 'rating' => 4.8, 'vendor' => 'Maison Noir'],
        ['name' => 'Obsidian Wireless Pods', 'price' => 'Ksh 18,900', 'image' => asset('img/gtb5.webp'), 'rating' => 4.7, 'vendor' => 'Echo Prime'],
        ['name' => 'Titanium Sneaker X', 'price' => 'Ksh 31,250', 'image' => asset('img/gtb6.webp'), 'rating' => 4.9, 'vendor' => 'Urban Circuit'],
        ['name' => 'Glacier Minimal Lamp', 'price' => 'Ksh 15,400', 'image' => asset('img/gtbimg3.webp'), 'rating' => 4.7, 'vendor' => 'Lume Atelier'],
        ['name' => 'Carbon Carry Pack', 'price' => 'Ksh 16,750', 'image' => asset('img/banner1.png'), 'rating' => 4.6, 'vendor' => 'Aero Utility'],
        ['name' => 'Premium Gold Frame', 'price' => 'Ksh 11,800', 'image' => asset('img/banner2.png'), 'rating' => 4.8, 'vendor' => 'Frame House'],
        ['name' => 'Quantum VR Glasses', 'price' => 'Ksh 52,000', 'image' => asset('img/banner3.png'), 'rating' => 4.9, 'vendor' => 'Vision Grid'],
    ];

    $categories = [
        ['name' => 'Artist Merch', 'image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Streetwear', 'image' => 'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Music Gear', 'image' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Event Tickets', 'image' => 'https://images.unsplash.com/photo-1470229538611-16ba8c7ffbd7?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Collectibles', 'image' => 'https://images.unsplash.com/photo-1511379938547-c1f69419868d?auto=format&fit=crop&w=900&q=80'],
    ];

    $vendors = $homeVendors ?? [
        [
            'name' => 'Maison Noir',
            'logo' => 'https://images.unsplash.com/photo-1612810806695-30f7a8258391?auto=format&fit=crop&w=200&q=80',
            'image' => asset('img/gtb4.webp'),
            'rating' => 4.9,
            'products' => 248,
            'description' => 'A signature GTB community studio blending timeless style with expressive craft.',
        ],
        [
            'name' => 'Nova Time',
            'logo' => 'https://images.unsplash.com/photo-1578674473215-9cd6a2f8f795?auto=format&fit=crop&w=200&q=80',
            'image' => asset('img/gtb3.webp'),
            'rating' => 4.8,
            'products' => 173,
            'description' => 'Known in the GTB circle for thoughtful form, precision design, and everyday beauty.',
        ],
        [
            'name' => 'Vision Grid',
            'logo' => 'https://images.unsplash.com/photo-1600267165660-42f4d8d9f0f6?auto=format&fit=crop&w=200&q=80',
            'image' => asset('img/gtb5.webp'),
            'rating' => 4.9,
            'products' => 132,
            'description' => 'A forward-looking maker admired by the GTB community for bold, artistic product direction.',
        ],
    ];

    $vendorStats = $homeVendorStats ?? [
        'vendors' => count($vendors),
        'products' => (int) array_sum(array_map(fn ($vendor) => (int) ($vendor['products'] ?? 0), $vendors)),
        'units_sold' => 0,
    ];

    $headerSlides = [
        [
            'kicker' => 'GTB Creative Community',
            'title' => 'Underground Music Culture, All In One Marketplace',
            'subtitle' => 'Discover artist merch, streetwear drops, and creator-led products',
            'description' => 'GTB is where underground scenes meet commerce: independent artists, creators, and culture-first vendors selling to real fans.',
            'image' => asset('img/header1.png'),
            'primary' => ['label' => 'Explore Underground Marketplace', 'url' => route('shop')],
            'secondary' => ['label' => 'Join the Community', 'url' => route('home') . '#newsletter'],
        ],
        [
            'kicker' => 'Artist Marketplace',
            'title' => 'Artist Merchandise and Streetwear Drops',
            'subtitle' => 'Premium underground style and creator products',
            'description' => 'Shop independent artist merchandise, limited streetwear, and music-inspired collections built for culture-driven audiences.',
            'image' => asset('img/header2.png'),
            'primary' => ['label' => 'Explore Collections', 'url' => route('shop')],
            'secondary' => ['label' => 'Top Vendors', 'url' => route('home') . '#vendors'],
        ],
        [
            'kicker' => 'Independent Vendor Growth',
            'title' => 'Sell Products and Event Access to Real Fans',
            'subtitle' => 'Launch your vendor shop in a music-driven community',
            'description' => 'Register as a vendor and sell digital or physical products while GTB handles marketplace discovery and order flow.',
            'image' => asset('img/header3.png'),
            'primary' => ['label' => 'Start Selling Online', 'url' => route('vendor.register')],
            'secondary' => ['label' => 'How GTB Works', 'url' => route('home') . '#about'],
        ],
    ];

@endphp

<section id="about" class="relative -mt-24 w-full">
    <div
        x-data="{
            current: 0,
            slides: @js($headerSlides),
            timer: null,
            touchStartX: 0,
            start() {
                if (this.timer) {
                    clearInterval(this.timer);
                }
                this.timer = setInterval(() => this.next(), 5500);
            },
            next() {
                this.current = (this.current + 1) % this.slides.length;
            },
            prev() {
                this.current = (this.current - 1 + this.slides.length) % this.slides.length;
            },
            goTo(i) {
                this.current = i;
            },
            handleTouchStart(event) {
                this.touchStartX = event.changedTouches[0].screenX;
            },
            handleTouchEnd(event) {
                const touchEndX = event.changedTouches[0].screenX;
                const delta = this.touchStartX - touchEndX;

                if (Math.abs(delta) < 95) {
                    return;
                }

                if (delta > 0) {
                    this.next();
                } else {
                    this.prev();
                }
            }
        }"
        x-init="start()"
        @mouseenter="clearInterval(timer)"
        @mouseleave="start()"
        @touchstart.passive="handleTouchStart($event)"
        @touchend.passive="handleTouchEnd($event)"
        class="relative overflow-hidden border-b border-[#D4AF37]/25"
    >
        <template x-for="(slide, index) in slides" :key="index">
            <div x-show="current === index" x-transition.opacity.duration.700ms class="relative min-h-screen">
                <img :src="slide.image" :alt="slide.title" class="absolute inset-0 h-full w-full object-cover opacity-30 blur-[1px]" />
                <img :src="slide.image" :alt="slide.title" class="absolute inset-0 h-full w-full object-contain object-center" />
                <div class="absolute inset-0 bg-gradient-to-r from-[#070707f0] via-[#090909c5] to-[#1a120880]"></div>

                <div class="relative z-10 flex min-h-screen items-center px-6 pb-10 pt-28 md:px-10 lg:px-14">
                    <div class="max-w-2xl">
                        <p class="mb-4 inline-flex items-center rounded-full border border-[#D4AF37]/40 bg-[#120e08]/80 px-4 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-[#E8C66D]" x-text="slide.kicker"></p>
                        <h1 class="text-4xl font-extrabold leading-tight text-white md:text-6xl" x-text="slide.title"></h1>
                        <p class="mt-4 text-lg text-[#E2D3AD]" x-text="slide.subtitle"></p>
                        <p class="mt-4 max-w-2xl text-[#CCBC95]" x-text="slide.description"></p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <a :href="slide.primary.url" class="lux-btn-primary" x-text="slide.primary.label"></a>
                            <a :href="slide.secondary.url" class="lux-btn-secondary" x-text="slide.secondary.label"></a>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <button @click="prev()" class="absolute left-4 top-1/2 z-20 hidden -translate-y-1/2 rounded-full border border-[#D4AF37]/35 bg-[#0f0f0f]/75 p-2 text-[#F5DC97] transition hover:border-[#B22222] hover:text-white md:block" aria-label="Previous header slide">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7" /></svg>
        </button>
        <button @click="next()" class="absolute right-4 top-1/2 z-20 hidden -translate-y-1/2 rounded-full border border-[#D4AF37]/35 bg-[#0f0f0f]/75 p-2 text-[#F5DC97] transition hover:border-[#B22222] hover:text-white md:block" aria-label="Next header slide">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
        </button>

        <div class="absolute bottom-5 left-1/2 z-20 flex -translate-x-1/2 items-center gap-2">
            <template x-for="(_, dotIndex) in slides" :key="dotIndex">
                <button @click="goTo(dotIndex)" class="h-2.5 w-8 rounded-full border border-[#D4AF37]/40 transition" :class="current === dotIndex ? 'bg-[#D4AF37]' : 'bg-[#0f0f0f]/80'"></button>
            </template>
        </div>
    </div>
</section>

<section id="deals" class="mx-auto mt-16 w-[95%] max-w-7xl">
    <div class="mb-8 flex items-end justify-between gap-4">
        <h2 class="section-title">Featured Products</h2>
        <a href="{{ route('shop') }}" class="text-sm font-medium text-[#E1C36B] transition hover:text-[#F2D993]">View all products →</a>
    </div>

    <div class="relative mt-8 overflow-hidden rounded-xl border border-[#2f2618] bg-[#0d0d0d] py-6">
        <div class="pointer-events-none absolute inset-y-0 left-0 z-10 w-14 bg-gradient-to-r from-[#0d0d0d] to-transparent"></div>
        <div class="pointer-events-none absolute inset-y-0 right-0 z-10 w-14 bg-gradient-to-l from-[#0d0d0d] to-transparent"></div>

        <div class="infinite-scroll-track flex w-max items-stretch gap-4 px-4 md:gap-6 md:px-6">
            @foreach ($featuredProducts as $product)
                <div class="w-[260px] shrink-0 md:w-[300px]">
                    <x-product-card :name="$product['name']" :price="$product['price']" :image="$product['image']" :rating="$product['rating']" :vendor="$product['vendor']" />
                </div>
            @endforeach
            @foreach ($featuredProducts as $product)
                <div class="w-[260px] shrink-0 md:w-[300px]">
                    <x-product-card :name="$product['name']" :price="$product['price']" :image="$product['image']" :rating="$product['rating']" :vendor="$product['vendor']" />
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="categories" class="mx-auto mt-20 w-[95%] max-w-7xl">
    <h2 class="section-title">Shop by Category</h2>
    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($categories as $category)
            <article class="group relative overflow-hidden rounded-lg border border-[#3a2f1c]">
                <img src="{{ $category['image'] }}" alt="{{ $category['name'] }}" class="h-52 w-full object-cover transition duration-500 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-[#080808] via-[#11111166] to-[#D4AF3726]"></div>
                <div class="absolute inset-x-0 bottom-0 p-4">
                    <h3 class="text-lg font-bold text-[#F8EECF]">{{ $category['name'] }}</h3>
                </div>
            </article>
        @endforeach
    </div>
</section>

<section id="vendors" class="mx-auto mt-20 w-[95%] max-w-7xl">
    <h2 class="section-title">Top Vendors</h2>
    <p class="mt-3 max-w-3xl text-[#BCAA82]">Meet trusted stores helping shape the GTB community experience—with the option to sell online through our premium marketplace tools.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Vendors</p>
            <p class="mt-2 text-3xl font-bold text-[#F3DE9C]">{{ number_format((int) ($vendorStats['vendors'] ?? 0)) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Products Listed</p>
            <p class="mt-2 text-3xl font-bold text-[#F3DE9C]">{{ number_format((int) ($vendorStats['products'] ?? 0)) }}</p>
        </div>
        <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Units Sold</p>
            <p class="mt-2 text-3xl font-bold text-[#F3DE9C]">{{ number_format((int) ($vendorStats['units_sold'] ?? 0)) }}</p>
        </div>
    </div>

    <div class="mt-8 space-y-6">
        @foreach ($vendors as $index => $vendor)
            <article class="group overflow-hidden rounded-xl border border-[#2f2618] bg-[#0d0d0d]">
                <div class="grid items-stretch lg:grid-cols-12">
                    <div class="lg:col-span-5 {{ $index % 2 !== 0 ? 'lg:order-2' : '' }}">
                        <div class="h-full overflow-hidden border-b border-[#2f2618] lg:border-b-0 {{ $index % 2 !== 0 ? 'lg:border-l' : 'lg:border-r' }}">
                            <img src="{{ $vendor['image'] }}" alt="{{ $vendor['name'] }}" class="h-72 w-full object-cover transition duration-500 group-hover:scale-105 lg:h-full" />
                        </div>
                    </div>

                    <div class="lg:col-span-7 {{ $index % 2 !== 0 ? 'lg:order-1' : '' }}">
                        <div class="flex h-full flex-col justify-center p-6 md:p-8 lg:p-10">
                            <div class="flex items-center gap-3">
                                <img src="{{ $vendor['logo'] }}" alt="{{ $vendor['name'] }} logo" class="h-10 w-10 rounded-lg border border-[#3a2f1c] object-cover" />
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[#D7B969]">Top Vendor</p>
                            </div>

                            <h3 class="mt-3 text-2xl font-bold text-[#F8EECF] md:text-3xl">{{ $vendor['name'] }}</h3>
                            <p class="mt-4 max-w-2xl text-[#BFAF86]">{{ $vendor['description'] }}</p>

                            <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-[#CDBB93]">
                                <span>★ {{ $vendor['rating'] }} rating</span>
                                <span>{{ $vendor['products'] }} products</span>
                                <span>Member vendor on GTB</span>
                            </div>

                            <div class="mt-7 flex flex-wrap gap-3">
                                <a href="{{ $vendor['profile_url'] ?? route('shop') }}" class="lux-btn-primary">Visit Store</a>
                                <a href="{{ route('vendor.register') }}" class="lux-btn-secondary">Sell With Us Online</a>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

<section class="mx-auto mt-20 w-[95%] max-w-7xl">
    <div class="relative overflow-hidden rounded-xl border border-[#2f2618] bg-gradient-to-r from-[#120e09] via-[#0f0f0f] to-[#1b0d0a] p-8 md:p-12">
        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-[#D4AF37]/20 blur-3xl"></div>
        <h2 class="section-title">Grow With the GTB Community</h2>
        <p class="mt-4 max-w-2xl text-[#CDBE98]">GTB centers artful discovery and creative community first. When you are ready, you can also sell online and share your work with engaged buyers.</p>
        <ul class="mt-6 grid gap-3 text-sm text-[#D8CAA4] md:grid-cols-3">
            <li class="rounded-lg border border-[#3a2f1c] bg-[#0f0f0f]/70 p-4">Be part of a community that values craft</li>
            <li class="rounded-lg border border-[#3a2f1c] bg-[#0f0f0f]/70 p-4">Simple tools when you choose to sell online</li>
            <li class="rounded-lg border border-[#3a2f1c] bg-[#0f0f0f]/70 p-4">Secure payments and trusted creator storefronts</li>
        </ul>
        <a href="{{ route('vendor.register') }}" class="lux-btn-primary mt-8">Sell With Us Online</a>
    </div>
</section>

<section class="mx-auto mt-20 w-[95%] max-w-5xl" id="newsletter">
    <div class="rounded-xl border border-[#2f2618] bg-[#0e0e0e]/80 p-8 md:p-10">
        <h2 class="text-center text-3xl font-extrabold text-white">Join the GTB Community</h2>
        <p class="mx-auto mt-3 max-w-2xl text-center text-[#BCAA82]">Get curated stories, new creative drops, and community updates.</p>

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
                <input x-model="email" type="email" required placeholder="Enter your email" class="h-12 flex-1 rounded-full border border-[#D4AF37]/45 bg-[#0a0a0a] px-5 text-sm text-[#F3E4BD] placeholder:text-[#9c8b64] focus:border-[#B22222] focus:outline-none">
                <button class="lux-btn-primary h-12 px-8" type="submit" :disabled="submitting" x-text="submitting ? 'Subscribing...' : 'Subscribe'"></button>
            </form>

            <div
                x-show="showPopup"
                x-transition.opacity.duration.200ms
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 px-4"
                @click.self="showPopup = false"
                style="display: none;"
            >
                <div class="w-full max-w-md rounded-xl border p-6 text-center shadow-2xl" :class="popupError ? 'border-[#B22222]/45 bg-[#170e0e]' : 'border-[#D4AF37]/45 bg-[#111111]'">
                    <h3 class="text-xl font-bold" :class="popupError ? 'text-[#F2B9B9]' : 'text-[#F4E8C0]'" x-text="popupTitle"></h3>
                    <p class="mt-2 text-sm" :class="popupError ? 'text-[#D9A9A9]' : 'text-[#C7B78E]'" x-text="popupMessage"></p>
                    <button class="lux-btn-primary mt-5 px-6 py-2" @click="showPopup = false">Close</button>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection