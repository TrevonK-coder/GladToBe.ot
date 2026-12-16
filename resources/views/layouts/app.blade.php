<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0B0A0C">
    @php
        $metaTitle = trim($__env->yieldContent('title', 'GTB Marketplace'));
        $metaDescription = trim($__env->yieldContent('meta_description', 'GTB (Glad To Be) is a multi-vendor marketplace for underground music culture, artist merchandise, streetwear, and event-driven products.'));
        $metaKeywords = trim($__env->yieldContent('meta_keywords', 'underground music marketplace, artist merchandise, streetwear marketplace, independent creators, event tickets'));
        $metaRobots = trim($__env->yieldContent('meta_robots', 'index,follow'));
        $metaImage = trim($__env->yieldContent('meta_image', asset('img/header1.jpg')));
        $canonicalUrl = trim($__env->yieldContent('canonical_url', url()->current()));
        $ogType = trim($__env->yieldContent('og_type', 'website'));
    @endphp

    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="{{ $metaKeywords }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="GTB (Glad To Be)">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:image:alt" content="GTB underground music marketplace cover">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImage }}">

    <link id="app-favicon" rel="icon" type="image/png" href="{{ asset('img/favicon-sm.png') }}">
    <style>
        @keyframes gtbLoaderPulse {
            0% { transform: scale(0.9); opacity: 0.65; }
            50% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(0.9); opacity: 0.65; }
        }

        .gtb-loader-logo {
            animation: gtbLoaderPulse 1s ease-in-out infinite;
        }

        /* Smooth cross-fade between pages (Chrome, Edge, Safari 18.2+). */
        @view-transition { navigation: auto; }
        ::view-transition-old(root), ::view-transition-new(root) { animation-duration: 180ms; }
        @media (prefers-reduced-motion: reduce) {
            @view-transition { navigation: none; }
        }
    </style>
    {{-- Load the next page while the finger is still on the link (Chrome/Android, Edge):
         taps on shop pages open instantly. Only plain read-only pages are listed. --}}
    <script type="speculationrules">
    {
        "prerender": [{
            "where": { "and": [
                { "href_matches": ["/", "/shop", "/shop/*", "/houses", "/events", "/events/*", "/vendors", "/vendors/*", "/cart", "/wishlist"] },
                { "not": { "selector_matches": "[data-no-prefetch]" } }
            ] },
            "eagerness": "moderate"
        }]
    }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&family=Pirata+One&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @yield('structured_data')
</head>
<body
    class="relative min-h-screen overflow-x-hidden bg-[#0B0A0C] pb-[calc(4.75rem+env(safe-area-inset-bottom))] text-[#EDE7E2] lg:pb-0"
    x-data="{
        showCartToast: false,
        toastTitle: 'Added to cart',
        toastIcon: '✓',
        cartToastMessage: 'Added to cart',
        toastTimeout: null,
        triggerCartToast(message, title = 'Added to cart', icon = '✓') {
            this.toastTitle = title;
            this.toastIcon = icon;
            this.cartToastMessage = message || 'Added to cart';
            this.showCartToast = true;

            if (this.toastTimeout) {
                clearTimeout(this.toastTimeout);
            }

            this.toastTimeout = setTimeout(() => {
                this.showCartToast = false;
            }, 2400);
        }
    }"
    @cart-toast.window="triggerCartToast($event.detail?.message)"
    @wishlist-toast.window="triggerCartToast($event.detail?.message, 'Wishlist updated', '❤')"
>
    <div id="app-screen-loader" class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#0B0A0C] transition-opacity duration-500">
        <div class="flex flex-col items-center gap-4">
            <img src="{{ asset('img/favicon-sm.png') }}" alt="Loading" class="gtb-loader-logo h-16 w-16 rounded-xl border border-[#E74F98]/35 bg-[#111111] p-2 shadow-[0_0_30px_rgba(231,79,152,0.3)]">
            <p class="text-xs uppercase tracking-[0.28em] text-[#C4B9B0]">Loading</p>
        </div>
    </div>

    {{-- Background glow as plain gradients: the old blurred circles were re-blurred by the phone's GPU on every scroll frame. --}}
    <div class="pointer-events-none fixed inset-0" style="background: radial-gradient(22rem 22rem at 0% 24%, rgba(178,34,34,0.14), transparent 70%), radial-gradient(30rem 30rem at 100% 4%, rgba(231,79,152,0.14), transparent 70%), radial-gradient(18rem 18rem at 48% 100%, rgba(231,79,152,0.07), transparent 70%);"></div>

    <x-navbar />

    <main class="relative z-10 pt-24">
        @if (session('success'))
            <div class="mx-auto mb-4 w-[95%] max-w-7xl rounded-lg border border-[#E74F98]/30 bg-[#110E11] px-4 py-3 text-sm text-[#E1D7CF]">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="mx-auto mb-4 w-[95%] max-w-7xl rounded-lg border border-[#B22222]/30 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ session('warning') }}
            </div>
        @endif
        @yield('content')
    </main>

    <div class="pointer-events-none fixed right-5 top-24 z-[70]" x-show="showCartToast" x-transition.opacity>
        <div class="cart-toast pointer-events-auto min-w-[240px] max-w-sm overflow-hidden rounded-xl border border-[#E74F98]/40 bg-gradient-to-br from-[#130E13] to-[#0f0f0f] shadow-[0_16px_40px_rgba(0,0,0,0.45)]">
            <div class="flex items-center gap-3 px-4 py-3">
                <div class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E74F98]/45 bg-[#1A131A] text-[#CDBEB0]">
                    <span x-text="toastIcon"></span>
                </div>
                <div>
                    <p class="text-sm font-semibold text-[#E2D9D2]" x-text="toastTitle"></p>
                    <p class="text-xs text-[#B3A9A0]" x-text="cartToastMessage"></p>
                </div>
            </div>
            <div class="h-1 w-full bg-[#1D151D]">
                <div class="cart-toast-bar h-full bg-gradient-to-r from-[#E74F98] via-[#CABBAD] to-[#B22222]"></div>
            </div>
        </div>
    </div>

    <x-footer />

    <script>
        (function () {
            const loader = document.getElementById('app-screen-loader');
            const favicon = document.getElementById('app-favicon');
            const baseIcon = favicon ? favicon.getAttribute('href') : null;
            const ghostIcon = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64"%3E%3Crect width="64" height="64" fill="%23070707"/%3E%3C/svg%3E';
            let faviconTimer = null;
            let isPrimaryIcon = true;

            function startLoader() {
                if (!loader) {
                    return;
                }

                loader.classList.remove('pointer-events-none', 'opacity-0');

                if (favicon && baseIcon && !faviconTimer) {
                    faviconTimer = setInterval(() => {
                        isPrimaryIcon = !isPrimaryIcon;
                        favicon.setAttribute('href', isPrimaryIcon ? baseIcon : ghostIcon);
                    }, 420);
                }
            }

            function stopLoader() {
                if (!loader) {
                    return;
                }

                loader.classList.add('opacity-0', 'pointer-events-none');

                if (faviconTimer) {
                    clearInterval(faviconTimer);
                    faviconTimer = null;
                }

                if (favicon && baseIcon) {
                    favicon.setAttribute('href', baseIcon);
                }
            }

            startLoader();

            const revealObserver = 'IntersectionObserver' in window
                ? new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-in');
                            revealObserver.unobserve(entry.target);
                        }
                    });
                }, { rootMargin: '0px 0px -8% 0px' })
                : null;
            // Show the page as soon as the HTML is ready; images keep loading in place
            // (waiting for window "load" held the whole page behind the loader).
            let navTimer = null;
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('.reveal').forEach((el) => revealObserver ? revealObserver.observe(el) : el.classList.add('is-in'));
                stopLoader();
            });

            // On leaving, only show the loader if the next page is slow to arrive.
            window.addEventListener('beforeunload', () => {
                navTimer = setTimeout(startLoader, 600);
            });

            // Coming back with the back button restores this page from memory: never leave it covered.
            window.addEventListener('pageshow', () => {
                if (navTimer) {
                    clearTimeout(navTimer);
                    navTimer = null;
                }
                stopLoader();
            });
        })();
    </script>
</body>
</html>