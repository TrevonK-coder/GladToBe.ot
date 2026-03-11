<footer id="contact" class="relative z-10 mt-24 border-t border-[#D4AF37]/20 bg-[#080808]/95">
    @php
        $helpCenterUrl = route('login');

        if (auth()->check()) {
            $role = (string) (auth()->user()->role ?? '');

            if ($role === 'vendor') {
                $helpCenterUrl = route('vendor.support');
            } elseif (in_array($role, ['admin', 'superadmin'], true)) {
                $helpCenterUrl = route('admin.support.index');
            } else {
                $helpCenterUrl = route('customer.support.inbox');
            }
        }
    @endphp

    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-14 md:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <h3 class="text-2xl font-extrabold tracking-[0.2em] text-[#F4D57D]">GTB</h3>
            <p class="mt-3 max-w-md text-sm leading-relaxed text-[#BFAF85]">A premium futuristic multi-vendor marketplace experience built for modern shoppers and ambitious vendors.</p>
            <div class="mt-5 flex items-center gap-3">
                <a href="#" class="rounded-full border border-[#D4AF37]/30 p-2 text-[#EADAA9] transition hover:border-[#B22222]">𝕏</a>
                <a href="#" class="rounded-full border border-[#D4AF37]/30 p-2 text-[#EADAA9] transition hover:border-[#B22222]">in</a>
                <a href="#" class="rounded-full border border-[#D4AF37]/30 p-2 text-[#EADAA9] transition hover:border-[#B22222]">ig</a>
            </div>
        </div>

        <div>
            <h4 class="text-sm font-semibold uppercase tracking-wider text-[#F4D57D]">Company</h4>
            <ul class="mt-4 space-y-2 text-sm text-[#BFAF85]">
                <li><a href="#about" class="transition hover:text-[#F8E5AE]">About</a></li>
                <li><a href="#" class="transition hover:text-[#F8E5AE]">Careers</a></li>
            </ul>
        </div>

        <div>
            <h4 class="text-sm font-semibold uppercase tracking-wider text-[#F4D57D]">Marketplace</h4>
            <ul class="mt-4 space-y-2 text-sm text-[#BFAF85]">
                <li><a href="{{ route('shop') }}" class="transition hover:text-[#F8E5AE]">Shop</a></li>
                <li><a href="{{ route('home') }}#categories" class="transition hover:text-[#F8E5AE]">Categories</a></li>
                <li><a href="{{ route('home') }}#deals" class="transition hover:text-[#F8E5AE]">Deals</a></li>
            </ul>
        </div>

        <div>
            <h4 class="text-sm font-semibold uppercase tracking-wider text-[#F4D57D]">Vendors & Support</h4>
            <ul class="mt-4 space-y-2 text-sm text-[#BFAF85]">
                <li><a href="{{ route('vendor.register') }}" class="transition hover:text-[#F8E5AE]">Sell on GTB</a></li>
                <li><a href="{{ $helpCenterUrl }}" class="transition hover:text-[#F8E5AE]">Help Center</a></li>
                <li><a href="{{ route('legal.privacy') }}" class="transition hover:text-[#F8E5AE]">Privacy Policy</a></li>
                <li><a href="{{ route('legal.terms') }}" class="transition hover:text-[#F8E5AE]">Terms of Service</a></li>
            </ul>
        </div>
    </div>
</footer>