@extends('layouts.app')

@section('title', 'GTB Customer | My Tickets')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('events.index') }}" class="lux-btn-secondary px-4 py-2 text-sm">Find More Events</a>
    </div>

    @include('customer.partials.orders-tabs', ['activeTab' => 'tickets'])

    <div class="overflow-hidden rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                        <th class="px-3 py-2">Event</th>
                        <th class="px-3 py-2">Ticket Code</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">QR</th>
                        <th class="px-3 py-2">Checkin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                            <td class="px-3 py-2">
                                <p>{{ optional($ticket->event)->title ?: 'Event' }}</p>
                                <p class="text-xs text-[#9f8f67]">{{ optional(optional($ticket->event)->start_at)->format('d M Y H:i') ?: '' }}</p>
                            </td>
                            <td class="px-3 py-2 font-mono text-xs">{{ $ticket->ticket_code }}</td>
                            <td class="px-3 py-2 uppercase">{{ $ticket->status }}</td>
                            <td class="px-3 py-2 text-xs">
                                @if($ticket->qr_code)
                                    <a href="{{ app(\App\Services\EventTicketService::class)->qrPreviewUrlForTicket($ticket) }}" target="_blank" class="text-[#E8D39B] hover:text-[#F3E2B6]">Open QR</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-3 py-2 text-xs text-[#B8A679]">{{ optional($ticket->checkin_time)->format('d M Y H:i') ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-[#BCA97D]">No tickets yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $tickets->links() }}</div>
    </div>
</section>
@endsection




from the og
{{-- TICKET BODY --}}
    <div class="flex flex-col items-center gap-3 border-t border-dashed border-[#2f2618] px-5 py-6">
        
        {{--@if($ticket->qr_code)

        <img
            src="{{ app(\App\Services\EventTicketService::class)->qrPreviewUrlForTicket($ticket) }}"
            alt="QR Code"
            class="h-40 w-40 rounded-lg border border-[#2f2618] bg-white p-2"
        >

        @endif --}}
        
        @if($ticket->qr_code)

            <img
                src="{{ route('tickets.qr.preview', $ticket) }}"
                alt="QR Code"
                class="h-40 w-40 rounded-lg border border-[#2f2618] bg-white p-2"
            />

        @endif