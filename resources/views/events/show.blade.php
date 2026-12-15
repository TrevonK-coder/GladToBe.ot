@extends('layouts.app')

@section('title', 'GTB Event | ' . $event->title)

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    <div class="overflow-hidden rounded-2xl border border-[#281F28] bg-[#0f0f0f]">
        <div class="relative">
            <img src="{{ $event->banner_path ? asset($event->banner_path) : asset('img/header2.webp') }}" alt="{{ $event->title }}" class="h-[320px] w-full object-cover md:h-[450px]">
            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 p-5 md:p-6">
                <p class="text-xs uppercase tracking-[0.16em] text-[#C2B4A8]">{{ optional($event->start_at)->format('D, d M Y H:i') }} @if($event->end_at) - {{ optional($event->end_at)->format('H:i') }} @endif</p>
                <h1 class="mt-2 text-3xl font-extrabold text-[#EAE4DE] md:text-4xl">{{ $event->title }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[#BCB0A5]">
                    <span>Hosted by {{ $event->vendor->vendor_store_name ?: $event->vendor->name }}</span>
                    @if($event->category)
                        <span class="rounded-full border border-[#E74F98]/55 bg-[#171217]/95 px-2 py-0.5 text-[10px] uppercase tracking-[0.12em] text-[#D7CBC1]">{{ $event->category->name }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid gap-6 p-6 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <p class="mt-5 whitespace-pre-line text-[#A89C91]">{{ $event->description }}</p>

                <div class="mt-6 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-xs text-[#8B807B]">Age Restriction</p>
                        <p class="mt-1 text-sm text-[#D5CBC2]">{{ $event->age_restriction ?: 'Not specified' }}</p>
                    </div>
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-xs text-[#8B807B]">Dress Code</p>
                        <p class="mt-1 text-sm text-[#D5CBC2]">{{ $event->dress_code ?: 'Open style' }}</p>
                    </div>
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <p class="text-xs text-[#8B807B]">Capacity</p>
                        <p class="mt-1 text-sm text-[#D5CBC2]">{{ number_format((int) $event->capacity) }} attendees</p>
                    </div>
                </div>

                @if($event->artist_lineup)
                    <div class="mt-6 rounded-lg border border-[#281F28] bg-[#111111] p-4">
                        <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Artist Lineup</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-[#D5CBC2]">{{ $event->artist_lineup }}</p>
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
                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Location</p>
                    <p class="mt-2 text-sm text-[#D5CBC2]">{{ $event->location_name ?: 'Venue TBA' }}</p>
                    <p class="mt-1 text-xs text-[#A19690]">{{ $event->address }}</p>
                    @if(!is_null($event->latitude) && !is_null($event->longitude))
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a
                                href="https://www.google.com/maps?q={{ $event->latitude }},{{ $event->longitude }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex rounded-lg border border-[#312531] bg-[#0f0f0f] px-2.5 py-1.5 text-xs text-[#CFC1B4] hover:text-[#DED4CB]"
                            >Open Map</a>
                            <a
                                href="https://www.google.com/maps/dir/?api=1&destination={{ $event->latitude }},{{ $event->longitude }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex rounded-lg border border-[#312531] bg-[#0f0f0f] px-2.5 py-1.5 text-xs text-[#CFC1B4] hover:text-[#DED4CB]"
                            >Get Directions</a>
                        </div>
                    @endif
                </div>

                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-4">
                    <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Ticket Types</p>
                    <div class="mt-3 space-y-3">
                        @forelse($event->ticketProducts as $ticket)
                            <div class="rounded-md border border-[#312531] p-3">
                                <p class="text-sm font-semibold text-[#E2D9D2]">{{ $ticket->name }}</p>
                                <p class="mt-1 text-xs text-[#A89C91]">Ksh {{ number_format((int) $ticket->price) }} @if($ticket->ticket_group_size) / group of {{ $ticket->ticket_group_size }} @endif</p>
                                <p class="mt-1 text-xs text-[#8B807B]">Stock: {{ (int) $ticket->stock }}</p>
                                <form action="{{ route('cart.add') }}" method="POST" class="mt-2 flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="slug" value="vp-{{ $ticket->id }}">
                                    <input type="number" name="quantity" min="1" max="{{ (int) ($ticket->ticket_max_per_order ?: 10) }}" value="1" class="h-9 w-20 rounded-md border border-[#312531] bg-[#0f0f0f] px-2 text-sm text-[#EDE7E2]">
                                    <button class="lux-btn-primary px-3 py-1.5 text-xs">Add ticket</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-[#A89C91]">No ticket products available yet.</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
