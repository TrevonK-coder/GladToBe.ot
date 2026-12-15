@php
    $activeTab = $activeTab ?? 'orders';
@endphp

<div class="mb-5 flex flex-wrap items-center gap-2">
    <a
        href="{{ route('customer.orders.index') }}"
        class="rounded-full border px-3 py-1.5 text-xs transition {{ $activeTab === 'orders' ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91] hover:border-[#E74F98]/35 hover:text-[#D6C9BE]' }}"
    >Orders</a>
    <a
        href="{{ route('customer.downloads.index') }}"
        class="rounded-full border px-3 py-1.5 text-xs transition {{ $activeTab === 'downloads' ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91] hover:border-[#E74F98]/35 hover:text-[#D6C9BE]' }}"
    >Downloads</a>
    <a
        href="{{ route('customer.tickets.index') }}"
        class="rounded-full border px-3 py-1.5 text-xs transition {{ $activeTab === 'tickets' ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91] hover:border-[#E74F98]/35 hover:text-[#D6C9BE]' }}"
    >Tickets</a>
</div>
