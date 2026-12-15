@extends('layouts.app')

@section('title', 'GTB Marketplace | Events')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    <div class="relative mb-8 overflow-hidden rounded-2xl border border-[#312531] bg-gradient-to-br from-[#110D11] via-[#0f0f0f] to-[#150F15] p-6 md:p-8">
        <div class="pointer-events-none absolute -right-20 -top-16 h-56 w-56 rounded-full bg-[#E74F98]/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 left-10 h-52 w-52 rounded-full bg-[#B22222]/15 blur-3xl"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Live Culture Calendar</p>
                <h1 class="text-3xl font-semibold text-[#E2D9D2] md:text-4xl">Find Events, Buy Tickets, Show Up Loud</h1>
                <p class="mt-2 max-w-2xl text-sm text-[#A89C91]">Explore curated nights, pop-ups, showcases, and festivals from verified GTB vendors. Filter by ticket category and lock your spot instantly.</p>
            </div>
            <a href="{{ route('shop') }}?type=ticket" class="lux-btn-secondary px-4 py-2 text-sm">Browse Ticket Products in Shop</a>
        </div>

        <form method="GET" class="relative mt-5 grid gap-3 md:grid-cols-12">
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search event name, lineup, description" class="h-10 rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] md:col-span-8">
            <input name="city" value="{{ $filters['city'] ?? '' }}" placeholder="City / area" class="h-10 rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2] md:col-span-3">
            <button class="lux-btn-primary h-10 rounded-lg text-sm md:col-span-1">Go</button>
            @if(!empty($filters['category']))
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
            @endif
        </form>

        <div class="relative mt-4 flex flex-wrap gap-2">
            <a href="{{ route('events.index', ['q' => $filters['q'] ?? '', 'city' => $filters['city'] ?? '']) }}" class="rounded-full border px-3 py-1 text-xs {{ empty($filters['category']) ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91]' }}">All Categories</a>
            @foreach(($categories ?? collect()) as $category)
                <a
                    href="{{ route('events.index', ['q' => $filters['q'] ?? '', 'city' => $filters['city'] ?? '', 'category' => $category->slug]) }}"
                    class="rounded-full border px-3 py-1 text-xs {{ ($filters['category'] ?? '') === $category->slug ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91]' }}"
                >{{ $category->name }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($events as $event)
            <article class="group overflow-hidden rounded-2xl border border-[#281F28] bg-[#0f0f0f] transition hover:-translate-y-0.5 hover:border-[#E74F98]/40">
                <a href="{{ route('events.show', $event->slug) }}" class="block">
                    <div class="relative">
                        <img src="{{ $event->banner_path ? asset($event->banner_path) : asset('img/header1.webp') }}" alt="{{ $event->title }}" class="h-52 w-full object-cover transition duration-500 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                        @if($event->category)
                            <span class="absolute left-3 top-3 rounded-full border border-[#E74F98]/55 bg-[#171217]/95 px-2.5 py-1 text-[10px] uppercase tracking-[0.12em] text-[#D7CBC1]">{{ $event->category->name }}</span>
                        @endif
                    </div>
                </a>
                <div class="p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">{{ optional($event->start_at)->format('D, d M Y, H:i') }}</p>
                    <h3 class="mt-2 text-lg font-semibold text-[#E2D9D2]">{{ $event->title }}</h3>
                    <p class="mt-1 text-xs text-[#BAAFA5]">By {{ $event->vendor->vendor_store_name ?: $event->vendor->name }}</p>
                    <p class="mt-2 text-sm text-[#A89C91]">{{ \Illuminate\Support\Str::limit($event->description, 120) }}</p>
                    <p class="mt-2 text-xs text-[#A19690]">{{ $event->location_name ?: 'Venue TBA' }}{{ $event->address ? ' - ' . $event->address : '' }}</p>

                    @php
                        $minTicket = $event->ticketProducts->min('price');
                    @endphp
                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-sm font-semibold text-[#D5CBC2]">From {{ $minTicket ? 'Ksh ' . number_format($minTicket) : 'TBA' }}</span>
                        <a href="{{ route('events.show', $event->slug) }}" class="text-sm text-[#CFC1B4] hover:text-[#DED4CB]">View event</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-6 text-[#A89C91] md:col-span-2 xl:col-span-3">No events found for your filters.</div>
        @endforelse
    </div>

    <div class="mt-6">{{ $events->links() }}</div>
</section>
@endsection
