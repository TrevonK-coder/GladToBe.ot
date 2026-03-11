@extends('layouts.app')

@section('title', 'Wishlist | GTB')

@section('content')
<section
    class="mx-auto w-[95%] max-w-7xl py-10"
    x-data="{
        itemsCount: {{ $totalItems }},
        removedSlugs: [],
        exitingSlugs: [],
        movingSlugs: [],
        removingSlugs: [],
        staggerDelay(slug) {
            const index = this.exitingSlugs.indexOf(slug);
            if (index < 0) {
                return '0ms';
            }

            const delay = Math.min(index * 55, 220);
            return `${delay}ms`;
        },
        async removeFromWishlist(slug, name) {
            if (this.removingSlugs.includes(slug)) {
                return;
            }

            this.removingSlugs.push(slug);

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

                if (data?.success && !data.in_wishlist) {
                    if (!this.exitingSlugs.includes(slug)) {
                        this.exitingSlugs.push(slug);
                    }

                    const delay = Math.min(this.exitingSlugs.indexOf(slug) * 55, 220);
                    setTimeout(() => {
                        if (!this.removedSlugs.includes(slug)) {
                            this.removedSlugs.push(slug);
                        }
                        this.exitingSlugs = this.exitingSlugs.filter((item) => item !== slug);
                    }, 220 + (delay > 0 ? delay : 0));

                    this.itemsCount = data.count;

                    window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: { count: data.count } }));
                    window.dispatchEvent(new CustomEvent('wishlist-toast', { detail: { message: `${name} removed from wishlist` } }));
                }
            } catch (error) {
                console.error('Failed to remove item from wishlist', error);
            } finally {
                this.removingSlugs = this.removingSlugs.filter((item) => item !== slug);
            }
        },
        async moveToCart(slug, name) {
            if (this.movingSlugs.includes(slug)) {
                return;
            }

            this.movingSlugs.push(slug);

            try {
                const response = await fetch('{{ route('wishlist.moveToCart') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ slug, quantity: 1 })
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (data?.success) {
                    if (!this.exitingSlugs.includes(slug)) {
                        this.exitingSlugs.push(slug);
                    }

                    const delay = Math.min(this.exitingSlugs.indexOf(slug) * 55, 220);
                    setTimeout(() => {
                        if (!this.removedSlugs.includes(slug)) {
                            this.removedSlugs.push(slug);
                        }
                        this.exitingSlugs = this.exitingSlugs.filter((item) => item !== slug);
                    }, 220 + (delay > 0 ? delay : 0));

                    this.itemsCount = data.wishlist_count;

                    window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.cart_count } }));
                    window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: { count: data.wishlist_count } }));
                    window.dispatchEvent(new CustomEvent('cart-toast', { detail: { message: `${name} moved to cart` } }));
                }
            } catch (error) {
                console.error('Failed to move item to cart', error);
            } finally {
                this.movingSlugs = this.movingSlugs.filter((item) => item !== slug);
            }
        }
    }"
    @wishlist-updated.window="itemsCount = $event.detail.count"
>
    <div class="rounded-xl border border-[#2f2618] bg-gradient-to-r from-[#101010] via-[#0e0e0e] to-[#1a1208] p-6 md:p-8">
        <h1 class="text-4xl font-bold text-white md:text-5xl">Your Wishlist</h1>
        <p class="mt-2 text-sm text-[#BCA97D]">Products you love, saved for later inspiration.</p>
        <p class="mt-4 text-sm text-[#E7D39F]">Total items: <span class="font-semibold" x-text="itemsCount"></span></p>
    </div>

    <div x-show="itemsCount === 0" class="mt-8 rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-10 text-center">
            <div class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full border border-[#D4AF37]/40 bg-[#14110b] text-[#E9D59F]">
                ❤
            </div>
            <h2 class="mt-4 text-2xl font-semibold text-[#F2E7C0]">Your wishlist is empty</h2>
            <p class="mt-2 text-sm text-[#BCA97D]">Browse products and tap the heart icon to save your favorites.</p>
            <a href="{{ route('shop') }}" class="lux-btn-primary mt-6">Discover Products</a>
    </div>

    <div x-show="itemsCount > 0" class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($items as $item)
            <article x-show="!removedSlugs.includes('{{ $item['slug'] }}')" class="wishlist-card group relative overflow-hidden rounded-lg border border-[#2f2618] bg-[#0f0f0f] transition duration-300 hover:-translate-y-1 hover:border-[#D4AF37]/45" :class="exitingSlugs.includes('{{ $item['slug'] }}') ? 'removing' : ''" :style="exitingSlugs.includes('{{ $item['slug'] }}') ? `transition-delay: ${staggerDelay('{{ $item['slug'] }}')}` : ''">
                    <button @click.prevent="removeFromWishlist('{{ $item['slug'] }}', '{{ addslashes($item['name']) }}')" class="absolute right-2 top-2 z-20 inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#D4AF37]/40 bg-[#121212]/90 text-[#B22222] transition hover:border-[#B22222]" :disabled="removingSlugs.includes('{{ $item['slug'] }}')" aria-label="Remove from wishlist">
                        ❤
                    </button>

                    <a href="{{ $item['url'] }}" class="block">
                        <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="h-44 w-full object-cover transition duration-500 group-hover:scale-105">
                        <div class="space-y-1 p-3">
                            <h3 class="line-clamp-2 min-h-[2.8rem] text-sm font-semibold text-[#F5ECCE]">{{ $item['name'] }}</h3>
                            <p class="text-sm font-bold text-[#E5C56A]">Ksh {{ number_format($item['price']) }}</p>
                            <p class="text-xs text-[#A99669]">
                                ★ {{ $item['rating'] }}
                                •
                                @if (!empty($item['vendor_profile_url']))
                                    <a href="{{ $item['vendor_profile_url'] }}" class="text-[#BDAA7D] transition hover:text-[#E5CF92]">{{ $item['vendor'] }}</a>
                                @else
                                    {{ $item['vendor'] }}
                                @endif
                            </p>
                        </div>
                    </a>

                    <div class="px-3 pb-3">
                        <button @click.prevent="moveToCart('{{ $item['slug'] }}', '{{ addslashes($item['name']) }}')" class="lux-btn-primary w-full rounded-md py-2 text-xs" :disabled="movingSlugs.includes('{{ $item['slug'] }}')" x-text="movingSlugs.includes('{{ $item['slug'] }}') ? 'Moving...' : 'Move to Cart'"></button>
                    </div>
                </article>
        @endforeach
    </div>
</section>
@endsection