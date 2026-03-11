<nav class="fixed inset-x-0 bottom-0 z-40 bg-[#0f0f0f]/95 border-t border-[#2f2618] grid grid-cols-5 gap-1 px-2 py-2 text-xs">
    <a href="{{ route('vendor.dashboard') }}" class="flex flex-col items-center gap-1">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        </svg>
        <span>Overview</span>
    </a>
    <div class="relative flex flex-col items-center gap-1 group">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6" />
        </svg>
        <span>Ops</span>
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 hidden group-hover:block bg-[#181818] border border-[#2f2618] rounded-xl shadow-lg p-2">
            <a href="{{ route('vendor.products') }}" class="block px-3 py-1 text-xs text-[#C8B68A] hover:text-[#ECD391]">Products</a>
            <a href="{{ route('vendor.events.index') }}" class="block px-3 py-1 text-xs text-[#C8B68A] hover:text-[#ECD391]">Events</a>
            <a href="{{ route('vendor.orders') }}" class="block px-3 py-1 text-xs text-[#C8B68A] hover:text-[#ECD391]">Orders</a>
            <a href="{{ route('vendor.shipping.index') }}" class="block px-3 py-1 text-xs text-[#C8B68A] hover:text-[#ECD391]">Shipping</a>
        </div>
    </div>
    <div class="relative flex flex-col items-center gap-1 group">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
        <span>Finance</span>
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 hidden group-hover:block bg-[#181818] border border-[#2f2618] rounded-xl shadow-lg p-2">
            <a href="{{ route('vendor.sales') }}" class="block px-3 py-1 text-xs text-[#C8B68A] hover:text-[#ECD391]">Sales</a>
            <a href="{{ route('vendor.wallet') }}" class="block px-3 py-1 text-xs text-[#C8B68A] hover:text-[#ECD391]">Withdraw</a>
        </div>
    </div>
    <a href="{{ route('vendor.profile') }}" class="flex flex-col items-center gap-1">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
        </svg>
        <span>Profile</span>
    </a>
    <a href="{{ route('vendor.support') }}" class="flex flex-col items-center gap-1">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
        </svg>
        <span>Help</span>
    </a>
</nav>
