@extends('layouts.app')

@section('title', 'GTB Event | ' . $event->title)

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    <div class="overflow-hidden rounded-2xl border border-[#2f2618] bg-[#0f0f0f]">
        <div class="relative">
            <img src="{{ $event->banner_path ? asset($event->banner_path) : asset('img/header2.png') }}" alt="{{ $event->title }}" class="h-[320px] w-full object-cover md:h-[450px]">
            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 p-5 md:p-6">
                <p class="text-xs uppercase tracking-[0.16em] text-[#D9C691]">{{ optional($event->start_at)->format('D, d M Y H:i') }} @if($event->end_at) - {{ optional($event->end_at)->format('H:i') }} @endif</p>
                <h1 class="mt-2 text-3xl font-extrabold text-[#F8EFD0] md:text-4xl">{{ $event->title }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[#D0BE91]">
                    <span>Hosted by {{ $event->vendor->vendor_store_name ?: $event->vendor->name }}</span>
                    @if($event->category)
                        <span class="rounded-full border border-[#D4AF37]/55 bg-[#1f170a]/95 px-2 py-0.5 text-[10px] uppercase tracking-[0.12em] text-[#F0DDA8]">{{ $event->category->name }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid gap-6 p-6 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <p class="mt-5 whitespace-pre-line text-[#BCA97D]">{{ $event->description }}</p>

                <div class="mt-6 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-xs text-[#9f8f67]">Age Restriction</p>
                        <p class="mt-1 text-sm text-[#E7D8B0]">{{ $event->age_restriction ?: 'Not specified' }}</p>
                    </div>
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-xs text-[#9f8f67]">Dress Code</p>
                        <p class="mt-1 text-sm text-[#E7D8B0]">{{ $event->dress_code ?: 'Open style' }}</p>
                    </div>
                    <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                        <p class="text-xs text-[#9f8f67]">Capacity</p>
                        <p class="mt-1 text-sm text-[#E7D8B0]">{{ number_format((int) $event->capacity) }} attendees</p>
                    </div>
                </div>

                @if($event->artist_lineup)
                    <div class="mt-6 rounded-lg border border-[#2f2618] bg-[#111111] p-4">
                        <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Artist Lineup</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-[#E7D8B0]">{{ $event->artist_lineup }}</p>
                    </div>
                @endif

                @if($event->gallery_images)
                    <div class="mt-6 grid gap-3 sm:grid-cols-3">
                        @foreach ((array) $event->gallery_images as $galleryImage)
                            <img src="{{ asset($galleryImage) }}" alt="{{ $event->title }} gallery" class="h-28 w-full rounded-lg object-cover">
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="space-y-4 lg:col-span-4">
                <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Location</p>
                    <p class="mt-2 text-sm text-[#E7D8B0]">{{ $event->location_name ?: 'Venue TBA' }}</p>
                    <p class="mt-1 text-xs text-[#B8A679]">{{ $event->address }}</p>
                    @if(!is_null($event->latitude) && !is_null($event->longitude))
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a
                                href="https://www.google.com/maps?q={{ $event->latitude }},{{ $event->longitude }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex rounded-lg border border-[#3a2f1c] bg-[#0f0f0f] px-2.5 py-1.5 text-xs text-[#E8D39B] hover:text-[#F3E2B6]"
                            >Open Map</a>
                            <a
                                href="https://www.google.com/maps/dir/?api=1&destination={{ $event->latitude }},{{ $event->longitude }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex rounded-lg border border-[#3a2f1c] bg-[#0f0f0f] px-2.5 py-1.5 text-xs text-[#E8D39B] hover:text-[#F3E2B6]"
                            >Get Directions</a>
                        </div>
                    @endif
                </div>

                <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Ticket Types</p>
                    <div class="mt-3 space-y-3">
                        @forelse($event->ticketProducts as $ticket)
                            <div class="rounded-md border border-[#3a2f1c] p-3">
                                <p class="text-sm font-semibold text-[#F4E8C0]">{{ $ticket->name }}</p>
                                <p class="mt-1 text-xs text-[#BCA97D]">Ksh {{ number_format((int) $ticket->price) }} @if($ticket->ticket_group_size) / group of {{ $ticket->ticket_group_size }} @endif</p>
                                <p class="mt-1 text-xs text-[#9f8f67]">Stock: {{ (int) $ticket->stock }}</p>
                                <form action="{{ route('cart.add') }}" method="POST" class="mt-2 flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="slug" value="vp-{{ $ticket->id }}">
                                    <input type="number" name="quantity" min="1" max="{{ (int) ($ticket->ticket_max_per_order ?: 10) }}" value="1" class="h-9 w-20 rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-2 text-sm text-[#F7EFD8]">
                                    <button class="lux-btn-primary px-3 py-1.5 text-xs">Add ticket</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-[#BCA97D]">No ticket products available yet.</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
