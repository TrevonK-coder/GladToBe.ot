@extends('layouts.app')

@section('title', 'GTB Vendor | Events')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-[#F4E8C0]">My Events</h2>
                <p class="mt-1 text-sm text-[#BCA97D]">Create and manage event listings for your ticket products.</p>
            </div>
            <a href="{{ route('vendor.events.create') }}" class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Create Event</a>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                        <th class="px-3 py-2">Event</th>
                        <th class="px-3 py-2">Category</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Ticket Types</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                            <td class="px-3 py-2">{{ $event->title }}</td>
                            <td class="px-3 py-2 text-xs text-[#B8A679]">{{ optional($event->category)->name ?: 'Uncategorized' }}</td>
                            <td class="px-3 py-2 text-xs text-[#B8A679]">{{ optional($event->start_at)->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2 uppercase">{{ $event->status }}</td>
                            <td class="px-3 py-2">{{ (int) $event->ticket_types_count }}</td>
                            <td class="px-3 py-2 text-xs">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('vendor.events.edit', $event) }}" class="text-[#E8D39B] hover:text-[#F3E2B6]">Edit</a>
                                    <a href="{{ route('vendor.events.attendees', $event) }}" class="text-[#E8D39B] hover:text-[#F3E2B6]">Attendees</a>
                                    <a href="{{ route('events.show', $event->slug) }}" class="text-[#E8D39B] hover:text-[#F3E2B6]">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-[#BCA97D]">No events yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $events->links() }}</div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
