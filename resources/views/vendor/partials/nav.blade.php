<div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
    <div>
        <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Vendor Space</p>
        <h1 class="text-xl font-semibold text-[#E2D9D2]">{{ auth()->user()->vendor_store_name }}</h1>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('vendor.events.index') }}" class="rounded-full border border-[#312531] bg-[#101010] px-4 py-1.5 text-sm text-[#B4A89E] transition hover:border-[#E74F98]/45 hover:text-[#CDBEB0]">Events</a>
        <a href="{{ route('vendors.show', ['slug' => auth()->user()->vendorProfileSlug()]) }}" class="rounded-full border border-[#312531] bg-[#101010] px-4 py-1.5 text-sm text-[#B4A89E] transition hover:border-[#E74F98]/45 hover:text-[#CDBEB0]">Public Preview</a>
        <a href="{{ route('shop') }}" class="rounded-full border border-[#312531] bg-[#101010] px-4 py-1.5 text-sm text-[#B4A89E] transition hover:border-[#E74F98]/45 hover:text-[#CDBEB0]">Back to Shop</a>
        <button class="relative flex items-center gap-2 px-2 py-1.5 rounded-full border border-[#312531] bg-[#101010] text-[#B4A89E] hover:border-[#E74F98]/45 hover:text-[#CDBEB0]" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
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
