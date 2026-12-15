@extends('layouts.app')

@section('title', 'GTB Marketplace | Shop')
@section('meta_description', 'Browse GTB marketplace products from independent vendors: underground artist merch, streetwear, music-related items, and creator-led drops.')
@section('meta_keywords', 'artist merchandise marketplace, underground music products, streetwear marketplace, independent vendor shop, GTB products')

@section('content')
<section
    class="mx-auto w-[95%] max-w-7xl py-10"
    x-data="{
        products: @js($products),
        categories: @js($categories),
        selectedCategories: [],
        minPrice: 0,
        maxPrice: 0,
        absoluteMin: 0,
        absoluteMax: 0,
        minRating: 0,
        productType: 'all',
        sortBy: 'popular',
        searchTerm: '',
        skipQueryUpdate: false,
        mobileFiltersOpen: false,
        mobileDraftMinPrice: 0,
        mobileDraftMaxPrice: 0,
        wishlistSlugs: @js($wishlistSlugs ?? []),
        activeHeartSlug: null,

        init() {
            if (!Array.isArray(this.products) || this.products.length === 0) {
                this.absoluteMin = 0;
                this.absoluteMax = 0;
                this.minPrice = 0;
                this.maxPrice = 0;
                this.mobileDraftMinPrice = 0;
                this.mobileDraftMaxPrice = 0;
                this.applyQueryState();
                return;
            }

            const prices = this.products.map((product) => product.price);
            this.absoluteMin = Math.min(...prices);
            this.absoluteMax = Math.max(...prices);
            this.minPrice = this.absoluteMin;
            this.maxPrice = this.absoluteMax;
            this.mobileDraftMinPrice = this.minPrice;
            this.mobileDraftMaxPrice = this.maxPrice;

            this.applyQueryState();

            this.$watch('selectedCategories', () => this.updateQuery());
            this.$watch('minPrice', () => this.updateQuery());
            this.$watch('maxPrice', () => this.updateQuery());
            this.$watch('minRating', () => this.updateQuery());
            this.$watch('productType', () => this.updateQuery());
            this.$watch('sortBy', () => this.updateQuery());
            this.$watch('searchTerm', () => this.updateQuery());

            window.addEventListener('popstate', () => {
                this.applyQueryState();
            });
        },

        applyQueryState() {
            this.skipQueryUpdate = true;

            const params = new URLSearchParams(window.location.search);
            const categoriesFromQuery = (params.get('categories') || '')
                .split(',')
                .map((item) => item.trim())
                .filter((item) => item && this.categories.includes(item));

            this.selectedCategories = categoriesFromQuery;

            const minFromQuery = Number(params.get('min'));
            const maxFromQuery = Number(params.get('max'));
            const ratingFromQuery = Number(params.get('rating'));
            const typeFromQuery = params.get('type');
            const sortFromQuery = params.get('sort');
            const searchFromQuery = params.get('q') || '';

            this.minPrice = !Number.isNaN(minFromQuery) && minFromQuery > 0 ? Math.max(this.absoluteMin, minFromQuery) : this.absoluteMin;
            this.maxPrice = !Number.isNaN(maxFromQuery) && maxFromQuery > 0 ? Math.min(this.absoluteMax, maxFromQuery) : this.absoluteMax;
            this.minRating = !Number.isNaN(ratingFromQuery) && [0, 3.5, 4.0, 4.5].includes(ratingFromQuery) ? ratingFromQuery : 0;
            this.productType = typeFromQuery === 'ticket' ? 'ticket' : 'all';
            this.sortBy = ['popular', 'price-low', 'price-high', 'most-sold'].includes(sortFromQuery) ? sortFromQuery : 'popular';
            this.searchTerm = searchFromQuery;

            if (this.minPrice > this.maxPrice) {
                this.minPrice = this.absoluteMin;
                this.maxPrice = this.absoluteMax;
            }

            this.mobileDraftMinPrice = this.minPrice;
            this.mobileDraftMaxPrice = this.maxPrice;

            this.skipQueryUpdate = false;
        },

        toggleCategory(category) {
            if (this.selectedCategories.includes(category)) {
                this.selectedCategories = this.selectedCategories.filter((item) => item !== category);
                this.closeMobileFilters();
                return;
            }

            this.selectedCategories.push(category);
            this.closeMobileFilters();
        },

        isSelected(category) {
            return this.selectedCategories.includes(category);
        },

        resetFilters() {
            this.selectedCategories = [];
            this.minPrice = this.absoluteMin;
            this.maxPrice = this.absoluteMax;
            this.mobileDraftMinPrice = this.absoluteMin;
            this.mobileDraftMaxPrice = this.absoluteMax;
            this.minRating = 0;
            this.productType = 'all';
            this.sortBy = 'popular';
            this.closeMobileFilters();
        },

        applyPriceFilters() {
            const normalizedMin = Number(this.mobileDraftMinPrice);
            const normalizedMax = Number(this.mobileDraftMaxPrice);

            this.minPrice = Number.isNaN(normalizedMin) ? this.absoluteMin : Math.max(this.absoluteMin, normalizedMin);
            this.maxPrice = Number.isNaN(normalizedMax) ? this.absoluteMax : Math.min(this.absoluteMax, normalizedMax);

            if (this.minPrice > this.maxPrice) {
                this.minPrice = this.absoluteMin;
                this.maxPrice = this.absoluteMax;
            }

            this.mobileDraftMinPrice = this.minPrice;
            this.mobileDraftMaxPrice = this.maxPrice;
            this.closeMobileFilters();
        },

        closeMobileFilters() {
            if (window.innerWidth < 1024) {
                this.mobileFiltersOpen = false;
            }
        },

        updateQuery() {
            if (this.skipQueryUpdate) {
                return;
            }

            const params = new URLSearchParams();

            if (this.selectedCategories.length > 0) {
                params.set('categories', this.selectedCategories.join(','));
            }

            if (this.minPrice > this.absoluteMin) {
                params.set('min', String(this.minPrice));
            }

            if (this.maxPrice < this.absoluteMax) {
                params.set('max', String(this.maxPrice));
            }

            if (this.minRating > 0) {
                params.set('rating', String(this.minRating));
            }

            if (this.productType === 'ticket') {
                params.set('type', 'ticket');
            }

            if (this.sortBy !== 'popular') {
                params.set('sort', this.sortBy);
            }

            if (this.searchTerm.trim().length > 0) {
                params.set('q', this.searchTerm.trim());
            }

            const query = params.toString();
            const newUrl = query ? `${window.location.pathname}?${query}` : window.location.pathname;
            const currentUrl = `${window.location.pathname}${window.location.search}`;

            if (newUrl !== currentUrl) {
                window.history.pushState({}, '', newUrl);
            }
        },

        formatCurrency(value) {
            return new Intl.NumberFormat('en-KE').format(value);
        },

        discount(product) {
            if (!product.old_price || product.old_price <= product.price) {
                return 0;
            }

            return Math.round(((product.old_price - product.price) / product.old_price) * 100);
        },

        async addToCart(slug, quantity = 1, productName = 'Product') {
            try {
                const response = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ slug, quantity })
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (data?.success) {
                    window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.count } }));
                    window.dispatchEvent(new CustomEvent('cart-toast', { detail: { message: `${productName} added to cart` } }));
                }
            } catch (error) {
                console.error('Failed to add to cart', error);
            }
        },

        isWishlisted(slug) {
            return this.wishlistSlugs.includes(slug);
        },

        async toggleWishlist(slug, productName = 'Product') {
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
                    if (data.in_wishlist) {
                        if (!this.wishlistSlugs.includes(slug)) {
                            this.wishlistSlugs.push(slug);
                        }
                    } else {
                        this.wishlistSlugs = this.wishlistSlugs.filter((item) => item !== slug);
                    }

                    this.activeHeartSlug = slug;
                    setTimeout(() => {
                        this.activeHeartSlug = null;
                    }, 280);

                    window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: { count: data.count } }));
                    window.dispatchEvent(new CustomEvent('wishlist-toast', { detail: { message: data.in_wishlist ? `${productName} saved to wishlist` : `${productName} removed from wishlist` } }));
                }
            } catch (error) {
                console.error('Failed to toggle wishlist', error);
            }
        },

        get filteredProducts() {
            let result = [...this.products];
            const safeMin = Math.min(this.minPrice, this.maxPrice);
            const safeMax = Math.max(this.minPrice, this.maxPrice);
            const hasCategoryFilter = this.selectedCategories.length > 0;
            const hasSearch = this.searchTerm.trim().length > 0;
            const hasPriceFilter = safeMin > this.absoluteMin || safeMax < this.absoluteMax;
            const hasRatingFilter = this.minRating > 0;
            const hasTypeFilter = this.productType !== 'all';
            const hasAnyFilter = hasCategoryFilter || hasSearch || hasPriceFilter || hasRatingFilter || hasTypeFilter;

            if (!hasAnyFilter) {
                result = [...this.products];
            }

            if (this.selectedCategories.length > 0) {
                result = result.filter((product) => this.selectedCategories.includes(product.category));
            }

            if (this.searchTerm.trim().length > 0) {
                const query = this.searchTerm.trim().toLowerCase();
                result = result.filter((product) => product.name.toLowerCase().includes(query) || product.vendor.toLowerCase().includes(query));
            }

            if (this.productType === 'ticket') {
                result = result.filter((product) => String(product.product_type || '') === 'event_ticket');
            }

            result = result.filter((product) => product.price >= safeMin && product.price <= safeMax);
            result = result.filter((product) => product.rating >= this.minRating);

            if (this.sortBy === 'price-low') {
                result.sort((a, b) => a.price - b.price);
            } else if (this.sortBy === 'price-high') {
                result.sort((a, b) => b.price - a.price);
            } else if (this.sortBy === 'most-sold') {
                result.sort((a, b) => b.sold - a.sold);
            } else {
                result.sort((a, b) => (b.sold - a.sold) || (b.vendor_product_id || 0) - (a.vendor_product_id || 0));
            }

            if (!hasAnyFilter && result.length === 0) {
                return [...this.products];
            }

            return result;
        }
    }"
>
    <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-[#121014] p-5 md:p-8">
        <img src="{{ asset('img/header1.webp') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-25">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0B0A0C] via-[#0B0A0Ccc] to-[#0B0A0C66]"></div>
        <div class="relative mb-5">
            <p class="kicker">Glad To Be &middot; Shop</p>
            <h1 class="poster mt-2 text-5xl text-[#F5F1EA] md:text-7xl">The Drop</h1>
            <p class="mt-2 max-w-md text-sm text-[#BAAFA5]">Tees, hoodies and pieces from the Glad To Be studio and the creators around it.</p>
        </div>
        <div class="relative">
        @if (!empty($selectedVendor))
            <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-xs text-[#C2B4A8]">
                <span class="uppercase tracking-[0.12em]">Filtered Vendor:</span>
                <span class="font-semibold text-[#D4C7BB]">{{ $selectedVendor->vendor_store_name ?: $selectedVendor->name }}</span>
                <a href="{{ route('shop') }}" class="ml-auto rounded-md border border-[#312531] bg-[#151515] px-2.5 py-1 text-[11px] text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Clear Vendor Filter</a>
            </div>
        @endif

        <div class="no-scrollbar -mx-5 flex gap-2 overflow-x-auto px-5 md:mx-0 md:flex-wrap md:px-0">
            <button
                @click="productType = 'all'; closeMobileFilters()"
                class="shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-sm font-semibold transition"
                :class="productType === 'all' ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#0f0f0f] text-[#B4A89E] hover:border-[#E74F98]/45 hover:text-[#CDBEB0]'"
            >
                All Products
            </button>

            <button
                @click="productType = 'ticket'; closeMobileFilters()"
                class="shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-sm font-semibold transition"
                :class="productType === 'ticket' ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#0f0f0f] text-[#B4A89E] hover:border-[#E74F98]/45 hover:text-[#CDBEB0]'"
            >
                Tickets
            </button>

            <button
                @click="selectedCategories = []; closeMobileFilters()"
                class="shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-sm font-semibold transition"
                :class="selectedCategories.length === 0 ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#0f0f0f] text-[#B4A89E] hover:border-[#E74F98]/45 hover:text-[#CDBEB0]'"
            >
                All Categories
            </button>

            <template x-for="category in categories" :key="category">
                <button
                    @click="toggleCategory(category)"
                    class="shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-sm font-semibold transition"
                    :class="isSelected(category) ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#0f0f0f] text-[#B4A89E] hover:border-[#E74F98]/45 hover:text-[#CDBEB0]'"
                    x-text="category"
                ></button>
            </template>
        </div>
        </div>
    </div>

    <x-reel-strip :reels="$reels ?? []" />

    <div class="mt-6 grid gap-5 lg:grid-cols-12">
        <div
            x-show="mobileFiltersOpen"
            x-transition.opacity
            class="fixed inset-0 z-[55] bg-black/60 backdrop-blur-sm lg:hidden"
            @click="mobileFiltersOpen = false; mobileDraftMinPrice = minPrice; mobileDraftMaxPrice = maxPrice"
        ></div>

        <aside class="min-w-0 space-y-4 lg:col-span-3">
            <div
                class="fixed inset-x-0 bottom-0 z-[60] max-h-[82vh] overflow-y-auto rounded-t-3xl border-t border-white/10 bg-[#121014] p-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] shadow-2xl transition-transform duration-300 lg:static lg:z-auto lg:max-h-none lg:translate-y-0 lg:overflow-visible lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none"
                :class="mobileFiltersOpen ? 'translate-y-0' : 'invisible translate-y-full lg:visible lg:translate-y-0'"
            >
                <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-white/20 lg:hidden"></div>
                <div class="mb-4 flex items-center justify-between lg:hidden">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-[#CFC1B4]">Filters</h2>
                    <button @click="mobileFiltersOpen = false; mobileDraftMinPrice = minPrice; mobileDraftMaxPrice = maxPrice" class="rounded-md border border-[#312531] px-3 py-1 text-xs text-[#C5B9AF]">Close</button>
                </div>

                <div class="rounded-lg border border-[#281F28] bg-[#0e0e0e] p-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-[#CFC1B4]">Filters</h2>

                <div class="mt-4 border-t border-[#281F28] pt-4">
                    <h3 class="text-sm font-semibold text-[#DFD5CC]">Category</h3>
                    <ul class="mt-3 space-y-2 text-sm text-[#ACA197]">
                        <li>
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="checkbox" :checked="selectedCategories.length === 0" @change="selectedCategories = []; closeMobileFilters()" class="accent-[#E74F98]">
                                All Products
                            </label>
                        </li>
                        <template x-for="category in categories" :key="`sidebar-${category}`">
                            <li>
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="checkbox" class="accent-[#E74F98]" :checked="isSelected(category)" @change="toggleCategory(category)">
                                    <span x-text="category"></span>
                                </label>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="mt-4 border-t border-[#281F28] pt-4">
                    <h3 class="text-sm font-semibold text-[#DFD5CC]">Product Type</h3>
                    <ul class="mt-3 space-y-2 text-sm text-[#ACA197]">
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="product_type" class="accent-[#E74F98]" :checked="productType === 'all'" @change="productType = 'all'; closeMobileFilters()"> All Products</label></li>
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="product_type" class="accent-[#E74F98]" :checked="productType === 'ticket'" @change="productType = 'ticket'; closeMobileFilters()"> Event Tickets</label></li>
                    </ul>
                </div>

                <div class="mt-4 border-t border-[#281F28] pt-4">
                    <h3 class="text-sm font-semibold text-[#DFD5CC]">Price (Ksh)</h3>
                    <div class="mt-3 grid grid-cols-2 gap-2 lg:hidden">
                        <input type="number" x-model.number="mobileDraftMinPrice" class="h-9 rounded-md border border-[#312531] bg-[#111111] px-2 text-xs text-[#C5B9AF]">
                        <input type="number" x-model.number="mobileDraftMaxPrice" class="h-9 rounded-md border border-[#312531] bg-[#111111] px-2 text-xs text-[#C5B9AF]">
                    </div>
                    <div class="mt-3 hidden grid-cols-2 gap-2 lg:grid">
                        <input type="number" x-model.number="minPrice" class="h-9 rounded-md border border-[#312531] bg-[#111111] px-2 text-xs text-[#C5B9AF]">
                        <input type="number" x-model.number="maxPrice" class="h-9 rounded-md border border-[#312531] bg-[#111111] px-2 text-xs text-[#C5B9AF]">
                    </div>
                    <p class="mt-2 text-xs text-[#8B807B]">Range: Ksh <span x-text="formatCurrency(absoluteMin)"></span> - Ksh <span x-text="formatCurrency(absoluteMax)"></span></p>
                    <button @click="applyPriceFilters()" class="mt-3 w-full rounded-md border border-[#E74F98]/40 bg-[#161116] py-2 text-xs font-semibold text-[#CEC0B3] lg:hidden">Apply Price</button>
                </div>


                <button @click="resetFilters()" class="mt-4 w-full rounded-md border border-[#E74F98]/40 bg-[#161116] py-2 text-xs font-semibold text-[#CEC0B3]">Reset Filters</button>
            </div>

            </div>
        </aside>

        <div class="min-w-0 space-y-4 lg:col-span-9">
            <div class="sticky top-[4.6rem] z-30 -mx-[2.5%] flex flex-wrap items-center gap-2 border-y border-white/10 bg-[#0B0A0C]/90 px-[2.5%] py-2.5 text-sm text-[#B6ABA1] backdrop-blur-xl md:static md:mx-0 md:rounded-2xl md:border md:px-4">
                <div class="flex w-full items-center gap-2 md:w-auto md:flex-1">
                    <button @click="mobileFiltersOpen = true; mobileDraftMinPrice = minPrice; mobileDraftMaxPrice = maxPrice" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full border border-white/15 bg-[#151216] px-4 text-xs font-bold uppercase tracking-[0.12em] text-[#F5F1EA] lg:hidden">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="1.8" d="M4 6h16M7 12h10M10 18h4"/></svg>
                        Filter
                    </button>
                    <input type="search" x-model="searchTerm" placeholder="Search the drop" class="h-10 min-w-0 flex-1 rounded-full border border-white/15 bg-[#151216] px-4 text-sm text-[#F5F1EA] placeholder:text-[#837872] focus:border-[#EA61A3]/60 focus:outline-none md:max-w-xs">
                    <select x-model="sortBy" aria-label="Sort products" class="h-10 w-[6.5rem] shrink-0 rounded-full border border-white/15 bg-[#151216] px-3 text-xs font-semibold text-[#F5F1EA] focus:outline-none">
                        <option value="popular">Popular</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="most-sold">Most Sold</option>
                    </select>
                </div>
                <p class="hidden text-xs md:block"><span class="text-[#F5F1EA]" x-text="filteredProducts.length"></span> pieces</p>
            </div>

            <div class="grid grid-cols-[repeat(2,minmax(0,1fr))] gap-x-3 gap-y-6 md:grid-cols-3 md:gap-x-5 xl:grid-cols-4">
                <template x-for="(product, index) in filteredProducts" :key="product.slug">
                    <article class="group rise-in" :style="`animation-delay:${Math.min(index, 8) * 60}ms`">
                        <div class="relative aspect-[4/5] overflow-hidden rounded-2xl bg-[#151216]">
                            <a :href="product.url" class="absolute inset-0" :aria-label="product.name">
                                <img :src="product.image" :alt="product.name" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105" />
                                <template x-if="(product.gallery || []).length > 1">
                                    <img :src="product.gallery[1]" alt="" loading="lazy" class="absolute inset-0 hidden h-full w-full object-cover opacity-0 transition duration-700 group-hover:scale-105 group-hover:opacity-100 md:block" />
                                </template>
                            </a>
                            <template x-if="product.mockup_3d">
                                <span class="pointer-events-none absolute bottom-2 left-2 inline-flex items-center gap-1 rounded-full bg-black/60 px-2 py-1 text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#F5F1EA] backdrop-blur">
                                    <svg class="h-3.5 w-3.5 text-[#EA61A3]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M12 2.8 20 7.4v9.2l-8 4.6-8-4.6V7.4l8-4.6Z"/><path d="m4 7.4 8 4.6 8-4.6M12 12v9.2"/></svg>
                                    3D
                                </span>
                            </template>
                            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/55 to-transparent"></div>
                            <template x-if="discount(product) > 0">
                                <span class="pointer-events-none absolute left-2 top-2 rounded-full bg-[#EA61A3] px-2 py-0.5 text-[11px] font-extrabold text-[#0B0A0C]" x-text="`-${discount(product)}%`"></span>
                            </template>
                            <template x-if="String(product.product_type || '') === 'event_ticket'">
                                <span class="pointer-events-none absolute bottom-2 left-2 rounded-full bg-black/60 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#F5F1EA] backdrop-blur">Ticket</span>
                            </template>

                            <button @click.prevent="toggleWishlist(product.slug, product.name)" class="absolute right-2 top-2 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full bg-black/45 text-[#F5F1EA] backdrop-blur transition hover:bg-black/70" :class="activeHeartSlug === product.slug ? 'heart-pop' : ''" aria-label="Save to wishlist">
                                <span x-show="activeHeartSlug === product.slug" class="heart-ring"></span>
                                <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" :class="isWishlisted(product.slug) ? 'text-[#EA61A3]' : 'text-[#F5F1EA]'">
                                    <path d="m12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z" stroke="currentColor" stroke-width="1.7" :fill="isWishlisted(product.slug) ? 'currentColor' : 'none'" />
                                </svg>
                            </button>

                            <template x-if="!(product.variation_options || []).length">
                                <button @click.prevent="addToCart(product.slug, 1, product.name)" class="absolute bottom-2 right-2 z-10 inline-flex h-9 items-center rounded-full bg-[#F5F1EA] px-3 text-[11px] font-extrabold uppercase tracking-[0.1em] text-[#0B0A0C] shadow-lg transition hover:bg-[#EA61A3]" aria-label="Add to bag">+ Bag</button>
                            </template>
                            <template x-if="(product.variation_options || []).length">
                                <a :href="product.url" class="absolute bottom-2 right-2 z-10 inline-flex h-9 items-center rounded-full bg-black/55 px-3 text-[11px] font-extrabold uppercase tracking-[0.1em] text-[#F5F1EA] backdrop-blur transition hover:bg-[#EA61A3] hover:text-[#0B0A0C]">Choose</a>
                            </template>
                        </div>

                        <div class="mt-2.5 px-0.5">
                            <p class="truncate text-[11px] font-semibold uppercase tracking-[0.14em] text-[#8B807B]" x-text="product.vendor"></p>
                            <a :href="product.url" class="mt-0.5 line-clamp-2 text-[15px] font-semibold leading-5 text-[#F5F1EA]" x-text="product.name"></a>
                            <div class="mt-1 flex items-baseline gap-2">
                                <p class="text-[15px] font-extrabold text-[#F191C0]" x-text="`Ksh ${formatCurrency(product.price)}`"></p>
                                <template x-if="discount(product) > 0">
                                    <p class="text-xs text-[#807772] line-through" x-text="`Ksh ${formatCurrency(product.old_price)}`"></p>
                                </template>
                                <template x-if="product.sold > 0">
                                    <p class="ml-auto text-[11px] text-[#8B807B]" x-text="`${product.sold} sold`"></p>
                                </template>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            <div x-show="filteredProducts.length === 0" class="rounded-lg border border-[#281F28] bg-[#0f0f0f] p-6 text-center text-sm text-[#A89C91]">
                Nothing in the drop matches that. Try another category or clear the filters.
            </div>
        </div>
    </div>
</section>
@endsection