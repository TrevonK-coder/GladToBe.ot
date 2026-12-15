@props(['reels' => []])

@if (count($reels))
    {{-- Shop "Watch the drop" strip: muted turning videos that play while on screen; a tap opens
         the full feed (/watch) at that piece. --}}
    <section class="mt-6" x-data x-init="window.gtbReels().then((m) => m.watchReels($el, { threshold: 0.6 }))" aria-label="Watch the drop">
        <div class="mb-3 flex items-end justify-between gap-3">
            <div>
                <p class="kicker">On video</p>
                <h2 class="poster text-3xl text-[#F5F1EA] md:text-4xl">Watch the drop</h2>
            </div>
            <a href="{{ route('watch') }}" class="inline-flex items-center gap-1.5 rounded-full border border-[#E74F98]/45 bg-[#1A131A] px-4 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-[#F5F1EA] transition hover:border-[#E74F98]">
                <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                <span class="md:hidden">Full screen</span><span class="hidden md:inline">Watch all</span>
            </a>
        </div>
        <div class="no-scrollbar -mx-[2.5vw] flex snap-x snap-mandatory gap-3 overflow-x-auto px-[2.5vw] pb-1 md:mx-0 md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:px-0 xl:grid-cols-6">
            @foreach ($reels as $reel)
                <a href="{{ route('watch', ['p' => $reel['slug']]) }}" class="group relative w-[44%] shrink-0 snap-start overflow-hidden rounded-2xl border border-white/10 bg-[#141215] md:w-auto">
                    <video
                        data-reel-src="{{ $reel['video'] }}"
                        @if ($reel['poster']) poster="{{ $reel['poster'] }}" @endif
                        muted loop playsinline preload="none"
                        class="aspect-[4/5] w-full object-cover transition duration-500 group-hover:scale-105"
                    ></video>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B0A0C] via-[#0B0A0Ccc] to-transparent p-3 pt-10">
                        <p class="line-clamp-2 text-[13px] font-semibold leading-tight text-[#F5F1EA]">{{ $reel['name'] }}</p>
                        <p class="mt-1 text-xs font-bold text-[#F094C1]">Ksh {{ number_format($reel['price']) }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
