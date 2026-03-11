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
        sortBy: 'top-rated',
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
            this.sortBy = ['top-rated', 'price-low', 'price-high', 'most-sold'].includes(sortFromQuery) ? sortFromQuery : 'top-rated';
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
            this.sortBy = 'top-rated';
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

            if (this.sortBy !== 'top-rated') {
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
                result.sort((a, b) => b.rating - a.rating);
            }

            if (!hasAnyFilter && result.length === 0) {
                return [...this.products];
            }

            return result;
        }
    }"
>
    <div class="rounded-xl border border-[#2f2618] bg-gradient-to-r from-[#101010] via-[#0e0e0e] to-[#1a1208] p-6 md:p-8">
        @if (!empty($selectedVendor))
            <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-xs text-[#D9C691]">
                <span class="uppercase tracking-[0.12em]">Filtered Vendor:</span>
                <span class="font-semibold text-[#F3DE9C]">{{ $selectedVendor->vendor_store_name ?: $selectedVendor->name }}</span>
                <a href="{{ route('shop') }}" class="ml-auto rounded-md border border-[#3a2f1c] bg-[#151515] px-2.5 py-1 text-[11px] text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Clear Vendor Filter</a>
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            <button
                @click="productType = 'all'; closeMobileFilters()"
                class="rounded-full border px-4 py-1.5 text-sm transition"
                :class="productType === 'all' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#0f0f0f] text-[#C8B68A] hover:border-[#D4AF37]/45 hover:text-[#ECD391]'"
            >
                All Products
            </button>

            <button
                @click="productType = 'ticket'; closeMobileFilters()"
                class="rounded-full border px-4 py-1.5 text-sm transition"
                :class="productType === 'ticket' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#0f0f0f] text-[#C8B68A] hover:border-[#D4AF37]/45 hover:text-[#ECD391]'"
            >
                Tickets
            </button>

            <button
                @click="selectedCategories = []; closeMobileFilters()"
                class="rounded-full border px-4 py-1.5 text-sm transition"
                :class="selectedCategories.length === 0 ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#0f0f0f] text-[#C8B68A] hover:border-[#D4AF37]/45 hover:text-[#ECD391]'"
            >
                All Categories
            </button>

            <template x-for="category in categories" :key="category">
                <button
                    @click="toggleCategory(category)"
                    class="rounded-full border px-4 py-1.5 text-sm transition"
                    :class="isSelected(category) ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#0f0f0f] text-[#C8B68A] hover:border-[#D4AF37]/45 hover:text-[#ECD391]'"
                    x-text="category"
                ></button>
            </template>
        </div>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-12">
        <div
            x-show="mobileFiltersOpen"
            x-transition.opacity
            class="fixed inset-0 z-40 bg-black/60 lg:hidden"
            @click="mobileFiltersOpen = false; mobileDraftMinPrice = minPrice; mobileDraftMaxPrice = maxPrice"
        ></div>

        <aside class="space-y-4 lg:col-span-3">
            <div
                class="fixed inset-y-0 left-0 z-50 w-[86vw] max-w-sm overflow-y-auto border-r border-[#2f2618] bg-[#0e0e0e] p-4 shadow-2xl transition-transform duration-300 lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:overflow-visible lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none"
                :class="mobileFiltersOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            >
                <div class="mb-4 flex items-center justify-between lg:hidden">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-[#E8D39B]">Filters</h2>
                    <button @click="mobileFiltersOpen = false; mobileDraftMinPrice = minPrice; mobileDraftMaxPrice = maxPrice" class="rounded-md border border-[#3a2f1c] px-3 py-1 text-xs text-[#D9C89B]">Close</button>
                </div>

                <div class="rounded-lg border border-[#2f2618] bg-[#0e0e0e] p-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-[#E8D39B]">Filters</h2>

                <div class="mt-4 border-t border-[#2f2618] pt-4">
                    <h3 class="text-sm font-semibold text-[#F1E2BA]">Category</h3>
                    <ul class="mt-3 space-y-2 text-sm text-[#BFAE84]">
                        <li>
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="checkbox" :checked="selectedCategories.length === 0" @change="selectedCategories = []; closeMobileFilters()" class="accent-[#D4AF37]">
                                All Products
                            </label>
                        </li>
                        <template x-for="category in categories" :key="`sidebar-${category}`">
                            <li>
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="checkbox" class="accent-[#D4AF37]" :checked="isSelected(category)" @change="toggleCategory(category)">
                                    <span x-text="category"></span>
                                </label>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="mt-4 border-t border-[#2f2618] pt-4">
                    <h3 class="text-sm font-semibold text-[#F1E2BA]">Product Type</h3>
                    <ul class="mt-3 space-y-2 text-sm text-[#BFAE84]">
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="product_type" class="accent-[#D4AF37]" :checked="productType === 'all'" @change="productType = 'all'; closeMobileFilters()"> All Products</label></li>
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="product_type" class="accent-[#D4AF37]" :checked="productType === 'ticket'" @change="productType = 'ticket'; closeMobileFilters()"> Event Tickets</label></li>
                    </ul>
                </div>

                <div class="mt-4 border-t border-[#2f2618] pt-4">
                    <h3 class="text-sm font-semibold text-[#F1E2BA]">Price (Ksh)</h3>
                    <div class="mt-3 grid grid-cols-2 gap-2 lg:hidden">
                        <input type="number" x-model.number="mobileDraftMinPrice" class="h-9 rounded-md border border-[#3a2f1c] bg-[#111111] px-2 text-xs text-[#D9C89B]">
                        <input type="number" x-model.number="mobileDraftMaxPrice" class="h-9 rounded-md border border-[#3a2f1c] bg-[#111111] px-2 text-xs text-[#D9C89B]">
                    </div>
                    <div class="mt-3 hidden grid-cols-2 gap-2 lg:grid">
                        <input type="number" x-model.number="minPrice" class="h-9 rounded-md border border-[#3a2f1c] bg-[#111111] px-2 text-xs text-[#D9C89B]">
                        <input type="number" x-model.number="maxPrice" class="h-9 rounded-md border border-[#3a2f1c] bg-[#111111] px-2 text-xs text-[#D9C89B]">
                    </div>
                    <p class="mt-2 text-xs text-[#9f8f67]">Range: Ksh <span x-text="formatCurrency(absoluteMin)"></span> - Ksh <span x-text="formatCurrency(absoluteMax)"></span></p>
                    <button @click="applyPriceFilters()" class="mt-3 w-full rounded-md border border-[#D4AF37]/40 bg-[#1a150d] py-2 text-xs font-semibold text-[#EFD792] lg:hidden">Apply Price</button>
                </div>

                <div class="mt-4 border-t border-[#2f2618] pt-4">
                    <h3 class="text-sm font-semibold text-[#F1E2BA]">Seller Rating</h3>
                    <ul class="mt-3 space-y-2 text-sm text-[#BFAE84]">
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="rating" class="accent-[#D4AF37]" :checked="minRating === 0" @change="minRating = 0; closeMobileFilters()"> All ratings</label></li>
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="rating" class="accent-[#D4AF37]" :checked="minRating === 4.5" @change="minRating = 4.5; closeMobileFilters()"> ★ 4.5 & above</label></li>
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="rating" class="accent-[#D4AF37]" :checked="minRating === 4.0" @change="minRating = 4.0; closeMobileFilters()"> ★ 4.0 & above</label></li>
                        <li><label class="flex cursor-pointer items-center gap-2"><input type="radio" name="rating" class="accent-[#D4AF37]" :checked="minRating === 3.5" @change="minRating = 3.5; closeMobileFilters()"> ★ 3.5 & above</label></li>
                    </ul>
                </div>

                <button @click="resetFilters()" class="mt-4 w-full rounded-md border border-[#D4AF37]/40 bg-[#1a150d] py-2 text-xs font-semibold text-[#EFD792]">Reset Filters</button>
            </div>

            <div class="mt-4 rounded-lg border border-[#2f2618] bg-[#0e0e0e] p-4 lg:block">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-[#E8D39B]">Top Seller Picks</h3>
                <p class="mt-2 text-xs text-[#BCA97D]">Browse products loved by the GTB community this week.</p>
                <a href="#" class="mt-4 inline-flex text-xs font-semibold text-[#E5C56A]">View picks →</a>
            </div>
            </div>
        </aside>

        <div class="space-y-4 lg:col-span-9">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#2f2618] bg-[#0d0d0d] px-4 py-3 text-sm text-[#C9B78E]">
                <p>Showing <span class="text-[#E8D39B]" x-text="filteredProducts.length"></span> products</p>
                <div class="flex items-center gap-3">
                    <button @click="mobileFiltersOpen = true; mobileDraftMinPrice = minPrice; mobileDraftMaxPrice = maxPrice" class="inline-flex h-9 items-center rounded-md border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#E7D7AA] lg:hidden">Filters</button>
                    <input type="text" x-model="searchTerm" placeholder="Search in shop..." class="h-9 w-44 rounded-md border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#E7D7AA] placeholder:text-[#96875f] focus:outline-none">
                    <span>Sort by:</span>
                    <select x-model="sortBy" class="rounded-md border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-[#E7D7AA] focus:outline-none">
                        <option value="top-rated">Top Rated</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="most-sold">Most Sold</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                <template x-for="product in filteredProducts" :key="product.name">
                    <article class="group relative overflow-hidden rounded-lg border border-[#2f2618] bg-[#0f0f0f] transition duration-300 hover:-translate-y-1 hover:border-[#D4AF37]/45 hover:shadow-[0_12px_28px_rgba(0,0,0,0.35)]">
                        <button @click.prevent="toggleWishlist(product.slug, product.name)" class="absolute right-2 top-2 z-20 inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#D4AF37]/40 bg-[#121212]/85 text-[#E8D39B] transition hover:border-[#B22222]" :class="activeHeartSlug === product.slug ? 'heart-pop' : ''" aria-label="Toggle wishlist">
                            <span x-show="activeHeartSlug === product.slug" class="heart-ring"></span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" :class="isWishlisted(product.slug) ? 'text-[#B22222]' : 'text-[#E8D39B]'">
                                <path d="m12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z" stroke="currentColor" stroke-width="1.7" :fill="isWishlisted(product.slug) ? 'currentColor' : 'none'" />
                            </svg>
                        </button>

                        <a :href="product.url" class="block">
                            <div class="relative overflow-hidden border-b border-[#2f2618] bg-[#141414]">
                                <img :src="product.image" :alt="product.name" class="h-44 w-full object-cover transition duration-500 group-hover:scale-105 md:h-48" />
                                <span class="absolute left-2 top-2 rounded-md bg-[#B22222] px-2 py-1 text-[11px] font-semibold text-white" x-text="`-${discount(product)}%`"></span>
                            </div>

                            <div class="space-y-2 p-3">
                                <h3 class="line-clamp-2 min-h-[2.8rem] text-sm font-semibold leading-5 text-[#F5ECCE]" x-text="product.name"></h3>

                                <template x-if="String(product.product_type || '') === 'event_ticket'">
                                    <span class="inline-flex rounded-full border border-[#D4AF37]/40 bg-[#1a150d] px-2 py-0.5 text-[10px] uppercase tracking-[0.12em] text-[#EFD792]">Event Ticket</span>
                                </template>

                                <template x-if="product.vendor_profile_url">
                                    <a :href="product.vendor_profile_url" class="truncate text-[11px] text-[#BFAF89] transition hover:text-[#E5CF92]" x-text="`By ${product.vendor}`"></a>
                                </template>
                                <template x-if="!product.vendor_profile_url">
                                    <p class="truncate text-[11px] text-[#A89872]" x-text="`By ${product.vendor}`"></p>
                                </template>

                                <div class="space-y-1">
                                    <p class="text-base font-bold text-[#E5C56A]" x-text="`Ksh ${formatCurrency(product.price)}`"></p>
                                    <p class="text-xs text-[#8f8263] line-through" x-text="`Ksh ${formatCurrency(product.old_price)}`"></p>
                                </div>

                                <div class="flex items-center justify-between text-xs text-[#BCAA81]">
                                    <p x-text="`★ ${product.rating}`"></p>
                                    <p x-text="`${product.sold} sold`"></p>
                                </div>
                            </div>
                        </a>

                        <div class="px-3 pb-3">
                            <button @click.prevent="addToCart(product.slug, 1, product.name)" class="lux-btn-primary w-full rounded-md py-2 text-xs">Add to Cart</button>
                        </div>
                    </article>
                </template>
            </div>

            <div x-show="filteredProducts.length === 0" class="rounded-lg border border-[#2f2618] bg-[#0f0f0f] p-6 text-center text-sm text-[#BCA97D]">
                No products match your filters. Try adjusting category, price range, or rating.
            </div>
        </div>
    </div>
</section>
@endsection