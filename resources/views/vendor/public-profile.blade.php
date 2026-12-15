@extends('layouts.app')

@section('title', ($vendor->vendor_store_name ?: $vendor->name) . ' | GTB Vendor')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl pb-10 pt-4">
    <div class="overflow-hidden rounded-2xl border border-[#281F28] bg-[#0f0f0f]">
        <div class="relative h-32 md:h-44">
            <img src="{{ $vendor->vendor_cover_image ? asset($vendor->vendor_cover_image) : asset('img/header2.webp') }}" alt="{{ $vendor->vendor_store_name ?: $vendor->name }} cover" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-r from-black/50 via-black/25 to-black/40"></div>
        </div>

        <div class="relative px-4 pb-4 pt-0 md:px-8 md:pb-6">
            <div class="-mt-10 flex flex-wrap items-end justify-between gap-3 md:-mt-14 md:gap-4">
                <div class="flex items-end gap-3 md:gap-4">
                    <img src="{{ $vendor->vendor_profile_image ? asset($vendor->vendor_profile_image) : asset('img/header1.webp') }}" alt="{{ $vendor->vendor_store_name ?: $vendor->name }}" class="h-20 w-20 rounded-full border-4 border-[#0f0f0f] object-cover shadow-lg md:h-28 md:w-28">
                    <div class="pb-0.5">
                        <h1 class="text-[1.85rem] font-semibold leading-tight text-[#E3DAD3] md:text-2xl">{{ $vendor->vendor_store_name ?: $vendor->name }}</h1>
                        <p class="text-xs text-[#B4A89E] md:text-sm">{{ '@' . ($vendor->vendor_username ?: \Illuminate\Support\Str::slug($vendor->vendor_store_name ?: $vendor->name, '_')) }}</p>
                    </div>
                </div>

                <a href="{{ route('shop', ['q' => $vendor->vendor_store_name ?: $vendor->name]) }}" class="lux-btn-primary rounded-lg px-4 py-1.5 text-xs md:px-5 md:py-2 md:text-sm">Shop this vendor</a>
            </div>

            @if ($vendor->vendor_tagline)
                <p class="mt-3 text-xs font-medium text-[#CBBCAE] md:text-sm">{{ $vendor->vendor_tagline }}</p>
            @endif

            @if ($vendor->vendor_shop_location)
                <p class="mt-1 text-xs text-[#C2B4A8] md:text-sm">📍 {{ $vendor->vendor_shop_location }}</p>
            @endif

            @if(!is_null($vendor->vendor_shop_latitude) && !is_null($vendor->vendor_shop_longitude))
                <a
                    href="https://www.google.com/maps/dir/?api=1&destination={{ $vendor->vendor_shop_latitude }},{{ $vendor->vendor_shop_longitude }}"
                    target="_blank"
                    rel="noopener"
                    class="mt-2 inline-flex rounded-full border border-[#312531] bg-[#151515] px-3 py-1 text-[11px] text-[#C4B9B0] transition hover:border-[#E74F98]/45 hover:text-[#D3C6BA]"
                >Get Directions to Shop</a>
            @endif

            <p class="mt-1.5 max-w-3xl text-sm leading-5 text-[#A89C91]">{{ $vendor->vendor_bio ?: 'Independent vendor on GTB. Explore curated products and latest drops from this store.' }}</p>

            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] md:gap-2 md:text-xs">
                @if ($vendor->vendor_instagram)
                    <a href="https://instagram.com/{{ ltrim($vendor->vendor_instagram, '@') }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-[#312531] bg-[#151515] px-2.5 py-0.5 text-[#C4B9B0] transition hover:border-[#E74F98]/45 hover:text-[#D3C6BA] md:px-3 md:py-1">Instagram {{ $vendor->vendor_instagram }}</a>
                @endif

                @if ($vendor->vendor_whatsapp)
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', $vendor->vendor_whatsapp) }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-[#312531] bg-[#151515] px-2.5 py-0.5 text-[#C4B9B0] transition hover:border-[#E74F98]/45 hover:text-[#D3C6BA] md:px-3 md:py-1">WhatsApp {{ $vendor->vendor_whatsapp }}</a>
                @endif

                @if ($vendor->vendor_website)
                    <a href="{{ $vendor->vendor_website }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-[#312531] bg-[#151515] px-2.5 py-0.5 text-[#C4B9B0] transition hover:border-[#E74F98]/45 hover:text-[#D3C6BA] md:px-3 md:py-1">Website</a>
                @endif
            </div>

        </div>
    </div>

    <div class="mt-6">
        <div class="mb-3 flex items-center justify-between gap-4">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Products</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($categories->take(4) as $category)
                    <span class="rounded-full border border-[#312531] bg-[#151515] px-2.5 py-1 text-[11px] text-[#A89C92]">{{ $category }}</span>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
            @forelse ($products as $product)
                <a href="{{ route('product.show', ['slug' => 'vp-' . $product->id]) }}" class="group relative overflow-hidden rounded-xl border border-[#281F28] bg-[#101010]">
                    <img src="{{ $product->image_path ? asset($product->image_path) : asset('img/header1.webp') }}" alt="{{ $product->name }}" class="h-52 w-full object-cover transition duration-500 group-hover:scale-105 md:h-64">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-3">
                        <p class="truncate text-sm font-semibold text-[#E8E1DA]">{{ $product->name }}</p>
                        <div class="mt-1 flex items-center justify-between gap-2 text-xs text-[#BCB0A5]">
                            <span>Ksh {{ number_format($product->price) }}</span>
                            <span>{{ number_format((int) ($product->units_sold ?? 0)) }} sold</span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-2 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-8 text-center text-sm text-[#A89C91] md:col-span-3">
                    This vendor has no active products yet.
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
