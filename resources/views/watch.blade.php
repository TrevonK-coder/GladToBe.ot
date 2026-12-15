@extends('layouts.app')

@section('title', 'Watch the drop | Glad To Be')
@section('meta_description', 'Swipe through Glad To Be tees and crews turning on video. Pick your size and add to bag without leaving the feed.')

@php
    $ksh = fn ($n) => 'Ksh ' . number_format((int) $n);
@endphp

@section('content')
<style>
    /* Phone feed: lift it out of <main>'s stacking layer so it covers the top bar, and lock the page
       behind it (no footer peeking, no double scrolling). */
    @media (max-width: 1023px) {
        main:has(.gtb-feed) { z-index: auto; }
        body:has(.gtb-feed) { overflow: hidden; }
        body:has(.gtb-feed) footer { display: none; }
    }
</style>
<script>
    window.gtbCart = { url: @js(route('cart.add')), token: @js(csrf_token()) };
</script>

@if (empty($reels))
    <section class="mx-auto w-[95%] max-w-3xl py-16 text-center">
        <p class="kicker">Watch</p>
        <h1 class="poster mt-2 text-5xl text-[#F5F1EA]">No videos yet</h1>
        <a href="{{ route('shop') }}" class="lux-btn-primary mt-6 inline-flex px-5 py-3 text-sm">Back to the shop</a>
    </section>
@else
    {{-- Phone: full-screen vertical swipe feed. Sits over the top bar, stops above the tab bar. --}}
    <div
        class="gtb-feed no-scrollbar fixed inset-x-0 top-0 z-[55] snap-y snap-mandatory overflow-y-scroll overscroll-contain bg-[#0B0A0C] lg:hidden"
        style="bottom: calc(4.75rem + env(safe-area-inset-bottom));"
        x-data="{ index: 0, total: {{ count($reels) }}, hint: true, start: @js($startSlug) }"
        x-init="
            if (start) { const el = $el.querySelector(`[data-slug='${CSS.escape(start)}']`); if (el) { $el.scrollTop = el.offsetTop; } }
            window.gtbReels().then((m) => m.watchReels($el, { scroller: $el, onActive: (i) => { index = i; if (i > 0) hint = false; } }));
        "
        aria-label="Video feed"
    >
        <div class="pointer-events-none fixed inset-x-0 top-0 z-20 flex items-center justify-between bg-gradient-to-b from-[#0B0A0C] via-[#0B0A0Ccc] to-transparent px-4 pb-6 pt-[max(env(safe-area-inset-top),0.75rem)]">
            <a href="{{ route('shop') }}" class="pointer-events-auto inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-black/40 text-[#F5F1EA] backdrop-blur" aria-label="Back to the shop">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <p class="poster text-2xl tracking-wide text-[#F5F1EA]">Watch <span class="text-[#E74F98]">the drop</span></p>
            <p class="min-w-10 text-right text-xs font-semibold tabular-nums text-[#C4B9B0]"><span x-text="index + 1">1</span> / {{ count($reels) }}</p>
        </div>

        @foreach ($reels as $i => $reel)
            <section
                class="relative flex h-full snap-start snap-always flex-col overflow-hidden"
                data-slug="{{ $reel['slug'] }}"
                x-data="reelItem(@js($reel))"
            >
                @if ($reel['poster'])
                    <img src="{{ $reel['poster'] }}" alt="" aria-hidden="true" loading="{{ $i < 2 ? 'eager' : 'lazy' }}" class="pointer-events-none absolute inset-0 h-full w-full scale-125 object-cover opacity-30 blur-2xl">
                @endif
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-transparent via-[#0B0A0C66] to-[#0B0A0C]"></div>

                <button type="button" class="relative mt-[4.25rem] flex min-h-0 flex-1 items-center justify-center" @click="toggle()" aria-label="Pause or play">
                    <video
                        x-ref="video"
                        data-reel-src="{{ $reel['video'] }}"
                        @if ($reel['poster']) poster="{{ $reel['poster'] }}" @endif
                        muted loop playsinline preload="none"
                        class="aspect-square max-h-full w-full object-contain"
                        style="-webkit-mask-image: radial-gradient(closest-side, #000 74%, transparent 100%); mask-image: radial-gradient(closest-side, #000 74%, transparent 100%);"
                    ></video>
                    <span x-show="paused" x-cloak class="absolute inline-flex h-16 w-16 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur">
                        <svg viewBox="0 0 24 24" class="ml-1 h-7 w-7" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    </span>
                </button>

                <div class="relative px-5 pb-5">
                    <p class="kicker">{{ $reel['category'] ?: 'Glad To Be' }}</p>
                    <div class="mt-1 flex items-end justify-between gap-3">
                        <h2 class="poster text-[2rem] leading-[0.95] text-[#F5F1EA]">{{ $reel['name'] }}</h2>
                        <p class="shrink-0 pb-1 text-lg font-bold text-[#F094C1]">{{ $ksh($reel['price']) }}</p>
                    </div>

                    @if ($reel['option'])
                        <div class="no-scrollbar -mx-5 mt-3 flex gap-2 overflow-x-auto px-5" :class="nudge && 'animate-pulse'" role="radiogroup" aria-label="{{ $reel['option']['title'] }}">
                            @foreach ($reel['option']['items'] as $item)
                                <button type="button" role="radio" @click="pick(@js($item))" :aria-checked="size === @js($item)"
                                    class="h-10 min-w-11 shrink-0 rounded-full border px-3 text-sm font-semibold transition"
                                    :class="size === @js($item) ? 'border-[#E74F98] bg-[#E74F98] text-[#0B0A0C]' : (nudge ? 'border-[#E74F98]/70 text-[#F5F1EA]' : 'border-white/20 bg-black/30 text-[#E1D7CF]')">{{ $item }}</button>
                            @endforeach
                        </div>
                        <p x-show="nudge" x-cloak class="mt-2 text-xs text-[#F094C1]">Pick a {{ strtolower($reel['option']['title']) }} first</p>
                    @endif

                    <div class="mt-3 grid grid-cols-[1fr_auto] gap-2">
                        <button type="button" @click="add()" :disabled="adding"
                            class="h-12 rounded-full bg-[#E74F98] text-sm font-bold uppercase tracking-[0.12em] text-[#0B0A0C] transition active:scale-[0.98] disabled:opacity-70"
                            x-text="added ? 'In your bag ✓' : (adding ? 'Adding…' : 'Add to bag')">Add to bag</button>
                        <a href="{{ $reel['url'] }}" class="inline-flex h-12 items-center rounded-full border border-white/20 bg-black/30 px-5 text-sm font-semibold text-[#F5F1EA]">Details</a>
                    </div>
                </div>

                @if ($i === 0 && count($reels) > 1)
                    <p x-show="hint" class="pointer-events-none absolute inset-x-0 top-[4.5rem] flex justify-center">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-black/45 px-3 py-1.5 text-[11px] uppercase tracking-[0.16em] text-[#E1D7CF] backdrop-blur">
                            <svg viewBox="0 0 24 24" class="h-3.5 w-3.5 animate-bounce" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 15l-6-6-6 6"/></svg>
                            Swipe up for more
                        </span>
                    </p>
                @endif
            </section>
        @endforeach
    </div>

    {{-- Desktop: a showroom grid; each video plays while it is on screen. --}}
    <section class="mx-auto hidden w-[95%] max-w-7xl py-10 lg:block"
        x-data
        x-init="window.gtbReels().then((m) => m.watchReels($el, { threshold: 0.5 }));
            const s = @js($startSlug); if (s) { const el = $el.querySelector(`[data-slug='${CSS.escape(s)}']`); el?.scrollIntoView({ block: 'center' }); }">
        <div class="mb-8 flex items-end justify-between gap-6">
            <div>
                <p class="kicker">Glad To Be &middot; Watch</p>
                <h1 class="poster mt-2 text-7xl text-[#F5F1EA]">Watch the drop</h1>
                <p class="mt-2 max-w-lg text-sm text-[#BAAFA5]">Every piece turning in the studio. Pick a size and add it to your bag right here, or open a piece to turn it yourself.</p>
            </div>
            <a href="{{ route('shop') }}" class="lux-btn-secondary shrink-0 px-5 py-3 text-sm">Back to the shop</a>
        </div>

        <div class="grid grid-cols-2 gap-6 xl:grid-cols-3">
            @foreach ($reels as $reel)
                <article class="group overflow-hidden rounded-3xl border border-white/10 bg-[#121014] transition hover:border-[#E74F98]/45" data-slug="{{ $reel['slug'] }}" x-data="reelItem(@js($reel))">
                    <div class="relative aspect-square cursor-pointer bg-[#141215]" @click="toggle()">
                        <video
                            x-ref="video"
                            data-reel-src="{{ $reel['video'] }}"
                            @if ($reel['poster']) poster="{{ $reel['poster'] }}" @endif
                            muted loop playsinline preload="none"
                            class="h-full w-full object-cover"
                        ></video>
                        <span x-show="paused" x-cloak class="absolute inset-0 m-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur">
                            <svg viewBox="0 0 24 24" class="ml-1 h-7 w-7" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                        <a href="{{ $reel['url'] }}" @click.stop class="absolute right-4 top-4 rounded-full bg-black/55 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#F5F1EA] opacity-0 backdrop-blur transition group-hover:opacity-100">Turn it yourself</a>
                    </div>
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="kicker">{{ $reel['category'] ?: 'Glad To Be' }}</p>
                                <h2 class="mt-1 text-lg font-semibold text-[#F5F1EA]"><a href="{{ $reel['url'] }}" class="hover:text-[#F094C1]">{{ $reel['name'] }}</a></h2>
                            </div>
                            <p class="shrink-0 text-lg font-bold text-[#F094C1]">{{ $ksh($reel['price']) }}</p>
                        </div>
                        @if ($reel['option'])
                            <div class="mt-4 flex flex-wrap gap-2" role="radiogroup" aria-label="{{ $reel['option']['title'] }}">
                                @foreach ($reel['option']['items'] as $item)
                                    <button type="button" role="radio" @click="pick(@js($item))" :aria-checked="size === @js($item)"
                                        class="h-9 min-w-10 rounded-full border px-3 text-sm font-semibold transition"
                                        :class="size === @js($item) ? 'border-[#E74F98] bg-[#E74F98] text-[#0B0A0C]' : (nudge ? 'border-[#E74F98]/70 text-[#F5F1EA]' : 'border-white/15 text-[#D7CDC4] hover:border-[#E74F98]/50')">{{ $item }}</button>
                                @endforeach
                            </div>
                            <p x-show="nudge" x-cloak class="mt-2 text-xs text-[#F094C1]">Pick a {{ strtolower($reel['option']['title']) }} first</p>
                        @endif
                        <button type="button" @click="add()" :disabled="adding"
                            class="mt-4 h-11 w-full rounded-full bg-[#E74F98] text-sm font-bold uppercase tracking-[0.12em] text-[#0B0A0C] transition hover:brightness-110 disabled:opacity-70"
                            x-text="added ? 'In your bag ✓' : (adding ? 'Adding…' : 'Add to bag')">Add to bag</button>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
