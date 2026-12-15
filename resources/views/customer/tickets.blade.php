@extends('layouts.app')

@section('title', 'GTB Customer | My Tickets')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">

<div class="mb-6 flex items-center justify-between">
    <h1 class="text-xl font-semibold text-[#CFC1B4]">My Event Tickets</h1>

    <a href="{{ route('events.index') }}" 
       class="rounded-lg border border-[#312531] bg-[#111111] px-4 py-2 text-sm text-[#CFC1B4] hover:border-[#E74F98]/50 hover:text-[#DED4CB]">
        Find More Events
    </a>
</div>

@include('customer.partials.orders-tabs', ['activeTab' => 'tickets'])

<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-2 mt-6">

@forelse($tickets as $ticket)

<div class="relative overflow-hidden rounded-xl border border-[#281F28] bg-[#0f0f0f] shadow-lg">

    {{-- HEADER --}}
    <div class="flex items-center justify-between border-b border-[#281F28] px-5 py-4">

        <div class="flex items-center gap-3">
            <img src="{{ asset('img/logo.png') }}" alt="GTB" class="h-8">
            <span class="text-sm text-[#AFA194]">GTB Event Ticket</span>
        </div>

        <span class="rounded-md bg-[#1B151B] px-3 py-1 text-xs uppercase tracking-wider text-[#CFC1B4]">
            {{ $ticket->status }}
        </span>

    </div>

    {{-- EVENT INFO --}}
    <div class="px-5 py-4">

        <h2 class="text-lg font-semibold text-[#DED4CB]">
            {{ optional($ticket->event)->title ?: 'Event' }}
        </h2>

        <p class="mt-1 text-xs text-[#8B807B]">
            {{ optional(optional($ticket->event)->start_at)->format('d M Y • H:i') ?: '' }}
        </p>

    </div>

    {{-- TICKET BODY --}}
    <div class="flex flex-col items-center gap-3 border-t border-dashed border-[#281F28] px-5 py-6">
        
        
        
        @if($ticket->qr_code)

            <img
                src="{{ app(\App\Services\EventTicketService::class)->qrPreviewUrlForTicket($ticket) }}"
                alt="QR Code"
                class="h-40 w-40 rounded-lg border border-[#281F28] bg-white p-2"
            />

        @endif

        <div class="text-center">

            <p class="text-xs text-[#8B807B]">Ticket Code</p>

            <p class="font-mono text-sm tracking-wider text-[#D5CBC2]">
                {{ $ticket->ticket_code }}
            </p>

        </div>

    </div>

    {{-- FOOTER --}}
    <div class="flex items-center justify-between border-t border-[#281F28] px-5 py-3 text-xs text-[#A19690]">

        <span>
            Check-in:
            {{ optional($ticket->checkin_time)->format('d M Y H:i') ?: 'Not used' }}
        </span>

        @if($ticket->qr_code)
        <a
            href="{{ app(\App\Services\EventTicketService::class)->qrPreviewUrlForTicket($ticket) }}"
            target="_blank"
            class="text-[#CFC1B4] hover:text-[#DED4CB]"
        >
            View QR
        </a>
        @endif

    </div>

</div>

@empty

<div class="col-span-full text-center py-10 text-[#A89C91]">
    You have no tickets yet.
</div>

@endforelse

</div>

<div class="mt-6">
{{ $tickets->links() }}
</div>

</section>
@endsection