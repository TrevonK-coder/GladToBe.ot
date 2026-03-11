@php
    $activeTab = $activeTab ?? 'orders';
@endphp

<div class="mb-5 flex flex-wrap items-center gap-2">
    <a
        href="{{ route('customer.orders.index') }}"
        class="rounded-full border px-3 py-1.5 text-xs transition {{ $activeTab === 'orders' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/35 hover:text-[#EBD8A9]' }}"
    >Orders</a>
    <a
        href="{{ route('customer.downloads.index') }}"
        class="rounded-full border px-3 py-1.5 text-xs transition {{ $activeTab === 'downloads' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/35 hover:text-[#EBD8A9]' }}"
    >Downloads</a>
    <a
        href="{{ route('customer.tickets.index') }}"
        class="rounded-full border px-3 py-1.5 text-xs transition {{ $activeTab === 'tickets' ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/35 hover:text-[#EBD8A9]' }}"
    >Tickets</a>
</div>
