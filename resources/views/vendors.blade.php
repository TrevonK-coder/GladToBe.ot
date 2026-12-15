@extends('layouts.app')

@section('title', 'GTB Marketplace | Vendors')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    <div class="overflow-hidden rounded-2xl border border-[#281F28] bg-gradient-to-br from-[#111111] via-[#0f0f0f] to-[#150F15]">
        <div class="grid items-stretch lg:grid-cols-12">
            <div class="space-y-4 p-6 md:p-8 lg:col-span-7 lg:p-10">
                <p class="inline-flex rounded-full border border-[#E74F98]/40 bg-[#171117]/80 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-[#CFC1B4]">Vendors of GTB</p>
                <h1 class="text-4xl font-bold leading-tight text-white md:text-5xl">Creative sellers shaping the marketplace.</h1>
                <p class="max-w-2xl text-sm text-[#B7ACA2] md:text-base">Explore independent brands, artisan studios, and modern product houses trusted by the GTB community. Every vendor brings a distinct aesthetic, strong quality, and reliable service.</p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('shop') }}" class="lux-btn-primary px-6 py-2.5 text-sm">Shop Products</a>
                    <a href="{{ route('vendor.register') }}" class="lux-btn-secondary px-6 py-2.5 text-sm">Become a Vendor</a>
                </div>
            </div>

            <div class="relative min-h-[260px] border-t border-[#281F28] lg:col-span-5 lg:border-l lg:border-t-0">
                <img src="{{ optional($vendors->first())->vendor_cover_image ? asset($vendors->first()->vendor_cover_image) : asset('img/header2.webp') }}" alt="GTB vendors" class="h-full w-full object-cover opacity-80">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></div>
                <div class="absolute bottom-4 left-4 right-4 rounded-xl border border-[#E74F98]/30 bg-[#111111]/70 p-4 backdrop-blur">
                    <p class="text-xs uppercase tracking-[0.2em] text-[#B3A79C]">Top Active Vendor</p>
                    <p class="mt-1 text-lg font-semibold text-[#D5C9BE]">{{ optional($vendors->first())->vendor_store_name ?: optional($vendors->first())->name ?: 'GTB Partner' }}</p>
                    <p class="text-sm text-[#C3B8AE]">{{ optional($vendors->first())->products_count ?? 0 }} products · {{ number_format((int) (optional($vendors->first())->units_sold ?? 0)) }} sold</p>
                    @if ($vendors->first())
                        <a href="{{ route('shop', ['vendor' => $vendors->first()->vendorProfileSlug()]) }}" class="mt-3 inline-flex rounded-lg border border-[#312531] bg-[#111111] px-3 py-1.5 text-xs text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Shop this vendor</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($vendors as $vendor)
            <article class="group overflow-hidden rounded-xl border border-[#281F28] bg-[#101010] transition duration-300 hover:-translate-y-1 hover:border-[#E74F98]/45 hover:shadow-[0_14px_30px_rgba(0,0,0,0.4)]">
                <div class="relative h-44 overflow-hidden border-b border-[#281F28]">
                    <img src="{{ $vendor->vendor_cover_image ? asset($vendor->vendor_cover_image) : asset('img/header2.webp') }}" alt="{{ $vendor->vendor_store_name ?: $vendor->name }} cover" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 inline-flex rounded-full border border-[#E74F98]/35 bg-[#0f0f0f]/80 px-2.5 py-1 text-[11px] text-[#CFC1B4]">{{ number_format((int) ($vendor->units_sold ?? 0)) }} sold</div>
                </div>

                <div class="space-y-3 p-4">
                    <div class="flex items-start gap-3">
                        <img src="{{ $vendor->vendor_profile_image ? asset($vendor->vendor_profile_image) : asset('img/header1.webp') }}" alt="{{ $vendor->vendor_store_name ?: $vendor->name }} logo" class="h-12 w-12 rounded-lg border border-[#312531] object-cover">
                        <div>
                            <h2 class="text-base font-semibold text-[#E3DAD3]">{{ $vendor->vendor_store_name ?: $vendor->name }}</h2>
                            <p class="text-xs text-[#A19690]">{{ $vendor->products_count }} products · {{ number_format((int) ($vendor->units_sold ?? 0)) }} sold</p>
                        </div>
                    </div>

                    <p class="text-sm leading-6 text-[#BAAFA5]">{{ $vendor->vendor_bio ?: 'Independent GTB vendor sharing curated products with the community.' }}</p>

                    <div class="flex flex-wrap gap-2">
                        @foreach ($vendor->vendorProducts->pluck('category')->filter()->unique()->take(3) as $category)
                            <span class="rounded-full border border-[#312531] bg-[#151515] px-2.5 py-1 text-[11px] text-[#A89C92]">{{ $category }}</span>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('vendors.show', ['slug' => $vendor->vendorProfileSlug()]) }}" class="inline-flex text-sm font-semibold text-[#F094C1]">View vendor profile →</a>
                        <a href="{{ route('shop', ['vendor' => $vendor->vendorProfileSlug()]) }}" class="inline-flex rounded-lg border border-[#312531] bg-[#111111] px-3 py-1.5 text-xs text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Shop this vendor</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection
