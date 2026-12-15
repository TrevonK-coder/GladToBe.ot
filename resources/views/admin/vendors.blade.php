@extends('layouts.app')

@section('title', 'GTB Admin | Vendors')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Vendor Directory',
        'subtitle' => 'Manage approvals, quality, and performance of marketplace vendors.',
        'active' => 'vendors',
    ])

    <form method="GET" action="{{ route('admin.vendors.index') }}" class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-3">
        <div class="grid gap-2 md:grid-cols-12">
            <input name="q" list="admin-vendor-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['q'] }}" placeholder="Search by name, email, store, username" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-8">
            <datalist id="admin-vendor-search-suggestions">
                @foreach ($vendors as $suggestionVendor)
                    @if($suggestionVendor->vendor_store_name)
                        <option value="{{ $suggestionVendor->vendor_store_name }}"></option>
                    @endif
                    <option value="{{ $suggestionVendor->name }}"></option>
                    <option value="{{ $suggestionVendor->email }}"></option>
                @endforeach
            </datalist>
            <select name="approval" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
                <option value="all" @selected($filters['approval'] === 'all')>All approvals</option>
                <option value="approved" @selected($filters['approval'] === 'approved')>Approved only</option>
                <option value="pending" @selected($filters['approval'] === 'pending')>Pending only</option>
            </select>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                    <th class="px-3 py-3">Vendor</th>
                    <th class="px-3 py-3">Products</th>
                    <th class="px-3 py-3">Orders</th>
                    <th class="px-3 py-3">Revenue</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vendors as $vendor)
                    <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                        <td class="px-3 py-3">
                            <a href="{{ route('admin.vendors.show', $vendor) }}" class="font-semibold text-[#E2D9D2] hover:text-[#F094C1]">
                                {{ $vendor->vendor_store_name ?: $vendor->name }}
                            </a>
                            <p class="text-xs text-[#A19690]">{{ $vendor->email }}</p>
                        </td>
                        <td class="px-3 py-3">{{ number_format((int) $vendor->vendor_products_count) }}</td>
                        <td class="px-3 py-3">{{ number_format((int) $vendor->vendor_orders_count) }}</td>
                        <td class="px-3 py-3">Ksh {{ number_format((int) ($vendor->revenue_total ?? 0)) }}</td>
                        <td class="px-3 py-3">
                            @if ($vendor->vendor_approved_at)
                                <span class="rounded-full border border-[#281F28] bg-[#132017] px-2 py-0.5 text-[11px] text-[#8EDB9C]">Approved</span>
                            @else
                                <span class="rounded-full border border-[#281F28] bg-[#2a1414] px-2 py-0.5 text-[11px] text-[#F2B9B9]">Pending</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if ($canApproveVendors)
                                <form action="{{ route('admin.vendors.approval.update', $vendor) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="approved" value="{{ $vendor->vendor_approved_at ? 0 : 1 }}">
                                    <button class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 py-1.5 text-xs font-semibold text-[#CEC0B3]">{{ $vendor->vendor_approved_at ? 'Unapprove' : 'Approve' }}</button>
                                </form>
                            @else
                                <span class="text-xs text-[#8B807B]">No permission</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-center text-[#A89C91]">No vendors found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $vendors->links() }}</div>
</section>
@endsection
