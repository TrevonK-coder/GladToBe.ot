<div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
    <div>
        <p class="text-xs uppercase tracking-[0.2em] text-[#9f8f67]">Vendor Space</p>
        <h1 class="text-xl font-semibold text-[#F4E8C0]">{{ auth()->user()->vendor_store_name }}</h1>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('vendor.events.index') }}" class="rounded-full border border-[#3a2f1c] bg-[#101010] px-4 py-1.5 text-sm text-[#C8B68A] transition hover:border-[#D4AF37]/45 hover:text-[#ECD391]">Events</a>
        <a href="{{ route('vendors.show', ['slug' => auth()->user()->vendorProfileSlug()]) }}" class="rounded-full border border-[#3a2f1c] bg-[#101010] px-4 py-1.5 text-sm text-[#C8B68A] transition hover:border-[#D4AF37]/45 hover:text-[#ECD391]">Public Preview</a>
        <a href="{{ route('shop') }}" class="rounded-full border border-[#3a2f1c] bg-[#101010] px-4 py-1.5 text-sm text-[#C8B68A] transition hover:border-[#D4AF37]/45 hover:text-[#ECD391]">Back to Shop</a>
        <button class="relative flex items-center gap-2 px-2 py-1.5 rounded-full border border-[#3a2f1c] bg-[#101010] text-[#C8B68A] hover:border-[#D4AF37]/45 hover:text-[#ECD391]" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span>Logout</span>
        </button>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
            @csrf
        </form>
    </div>
</div>
