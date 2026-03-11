<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $metaTitle = trim($__env->yieldContent('title', 'GTB Marketplace'));
        $metaDescription = trim($__env->yieldContent('meta_description', 'GTB (Glad To Be) is a multi-vendor marketplace for underground music culture, artist merchandise, streetwear, and event-driven products.'));
        $metaKeywords = trim($__env->yieldContent('meta_keywords', 'underground music marketplace, artist merchandise, streetwear marketplace, independent creators, event tickets'));
        $metaRobots = trim($__env->yieldContent('meta_robots', 'index,follow'));
        $metaImage = trim($__env->yieldContent('meta_image', asset('img/header1.png')));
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

    <link id="app-favicon" rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <style>
        @keyframes gtbLoaderPulse {
            0% { transform: scale(0.9); opacity: 0.65; }
            50% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(0.9); opacity: 0.65; }
        }

        .gtb-loader-logo {
            animation: gtbLoaderPulse 1s ease-in-out infinite;
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @yield('structured_data')
</head>
<body
    class="relative min-h-screen overflow-x-hidden bg-[#070707] text-[#F7EFD8]"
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
    <div id="app-screen-loader" class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#070707] transition-opacity duration-500">
        <div class="flex flex-col items-center gap-4">
            <img src="{{ asset('img/favicon.png') }}" alt="Loading" class="gtb-loader-logo h-16 w-16 rounded-xl border border-[#D4AF37]/35 bg-[#111111] p-2 shadow-[0_0_30px_rgba(212,175,55,0.3)]">
            <p class="text-xs uppercase tracking-[0.28em] text-[#D8C79C]">Loading</p>
        </div>
    </div>

    <div class="pointer-events-none fixed -left-24 top-16 h-80 w-80 rounded-full bg-[#B22222]/20 blur-3xl"></div>
    <div class="pointer-events-none fixed right-0 top-0 h-[28rem] w-[28rem] rounded-full bg-[#D4AF37]/20 blur-3xl"></div>
    <div class="pointer-events-none fixed bottom-0 left-1/3 h-64 w-64 rounded-full bg-[#D4AF37]/10 blur-3xl"></div>

    <x-navbar />

    <main class="relative z-10 pt-24">
        @if (session('success'))
            <div class="mx-auto mb-4 w-[95%] max-w-7xl rounded-lg border border-[#D4AF37]/30 bg-[#12110d] px-4 py-3 text-sm text-[#F3E6BD]">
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
        <div class="cart-toast pointer-events-auto min-w-[240px] max-w-sm overflow-hidden rounded-xl border border-[#D4AF37]/40 bg-gradient-to-br from-[#17120a] to-[#0f0f0f] shadow-[0_16px_40px_rgba(0,0,0,0.45)]">
            <div class="flex items-center gap-3 px-4 py-3">
                <div class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#D4AF37]/45 bg-[#1f190e] text-[#EED58F]">
                    <span x-text="toastIcon"></span>
                </div>
                <div>
                    <p class="text-sm font-semibold text-[#F4E8C0]" x-text="toastTitle"></p>
                    <p class="text-xs text-[#C6B58D]" x-text="cartToastMessage"></p>
                </div>
            </div>
            <div class="h-1 w-full bg-[#231b0f]">
                <div class="cart-toast-bar h-full bg-gradient-to-r from-[#D4AF37] via-[#f2d485] to-[#B22222]"></div>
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

            window.addEventListener('load', () => {
                setTimeout(stopLoader, 260);
            });

            window.addEventListener('beforeunload', () => {
                startLoader();
            });
        })();
    </script>
</body>
</html>