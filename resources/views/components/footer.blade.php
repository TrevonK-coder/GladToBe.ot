<footer id="contact" class="relative z-10 mt-24 border-t border-white/10 bg-[#08070A]">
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

    <div class="relative overflow-hidden">
        <p class="poster pointer-events-none select-none whitespace-nowrap px-4 pt-10 text-[22vw] leading-[0.8] text-white/[0.04] md:text-[13rem]" aria-hidden="true">Glad To Be</p>
    </div>

    <div class="mx-auto grid max-w-7xl gap-10 px-6 pb-14 pt-4 md:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <div class="flex items-center gap-3">
                <img src="{{ asset('img/logo-sm.png') }}" alt="" loading="lazy" class="h-10 w-10 rounded-xl bg-white object-contain p-1">
                <span class="blackletter text-3xl text-[#F5F1EA]">Glad <span class="text-[#EA61A3]">To</span> Be</span>
            </div>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-[#ACA198]">Glad To Be Free. Tees, crews and drops from the Glad To Be studio in Nairobi, plus merch and event tickets from the creators around it.</p>
            @if (config('services.gtb.instagram'))
                <a href="{{ config('services.gtb.instagram') }}" target="_blank" rel="noopener" class="mt-5 inline-flex items-center gap-2 rounded-full border border-white/15 px-4 py-2 text-sm font-semibold text-[#F5F1EA] transition hover:border-[#EA61A3]">Instagram ↗</a>
            @endif
        </div>

        <div>
            <h4 class="text-xs font-bold uppercase tracking-[0.2em] text-[#F191C0]">Shop</h4>
            <ul class="mt-4 space-y-2.5 text-sm text-[#ACA198]">
                <li><a href="{{ route('shop') }}" class="transition hover:text-[#F5F1EA]">The Drop</a></li>
                <li><a href="{{ route('events.index') }}" class="transition hover:text-[#F5F1EA]">Events &amp; tickets</a></li>
                <li><a href="{{ route('vendors.index') }}" class="transition hover:text-[#F5F1EA]">Stores</a></li>
                <li><a href="{{ route('vendor.register') }}" class="transition hover:text-[#F5F1EA]">Sell on Glad To Be</a></li>
            </ul>
        </div>

        <div>
            <h4 class="text-xs font-bold uppercase tracking-[0.2em] text-[#F191C0]">Help</h4>
            <ul class="mt-4 space-y-2.5 text-sm text-[#ACA198]">
                <li><a href="{{ $helpCenterUrl }}" class="transition hover:text-[#F5F1EA]">Help center</a></li>
                <li><a href="{{ route('legal.privacy') }}" class="transition hover:text-[#F5F1EA]">Privacy policy</a></li>
                <li><a href="{{ route('legal.terms') }}" class="transition hover:text-[#F5F1EA]">Terms of service</a></li>
            </ul>
        </div>
    </div>
    <p class="border-t border-white/5 px-6 py-5 text-center text-xs text-[#6F6661]">© {{ date('Y') }} Glad To Be. Glad To Be Free.</p>
</footer>
