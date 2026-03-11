@extends('layouts.app')

@section('title', 'GTB Admin | Customers')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Customer Management',
        'subtitle' => 'Review customer growth, verification, and purchase activity.',
        'active' => 'customers',
    ])

    <form method="GET" action="{{ route('admin.customers.index') }}" class="mb-5 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-3">
        <div class="grid gap-2 md:grid-cols-12">
            <input name="q" list="admin-customer-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['q'] }}" placeholder="Search by name, email, phone" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-8">
            <datalist id="admin-customer-search-suggestions">
                @foreach ($customers as $suggestionCustomer)
                    <option value="{{ $suggestionCustomer->name }}"></option>
                    <option value="{{ $suggestionCustomer->email }}"></option>
                    @if($suggestionCustomer->phone)
                        <option value="{{ $suggestionCustomer->phone }}"></option>
                    @endif
                @endforeach
            </datalist>
            <select name="verification" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-4">
                <option value="all" @selected($filters['verification'] === 'all')>All customers</option>
                <option value="verified" @selected($filters['verification'] === 'verified')>Verified only</option>
                <option value="unverified" @selected($filters['verification'] === 'unverified')>Unverified only</option>
            </select>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Orders</th>
                    <th class="px-3 py-3">Total Spend</th>
                    <th class="px-3 py-3">Verification</th>
                    <th class="px-3 py-3">Joined</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                        <td class="px-3 py-3">
                            <p class="font-semibold">{{ $customer->name }}</p>
                            <p class="text-xs text-[#B8A679]">{{ $customer->email }} @if($customer->phone)· {{ $customer->phone }}@endif</p>
                        </td>
                        <td class="px-3 py-3">{{ number_format((int) $customer->customer_orders_count) }}</td>
                        <td class="px-3 py-3">Ksh {{ number_format((int) ($customer->spend_total ?? 0)) }}</td>
                        <td class="px-3 py-3">
                            @if ($customer->email_verified_at)
                                <span class="rounded-full border border-[#2f2618] bg-[#132017] px-2 py-0.5 text-[11px] text-[#8EDB9C]">Verified</span>
                            @else
                                <span class="rounded-full border border-[#2f2618] bg-[#2a1414] px-2 py-0.5 text-[11px] text-[#F2B9B9]">Unverified</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-xs text-[#B8A679]">{{ optional($customer->created_at)->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-6 text-center text-[#BCA97D]">No customers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $customers->links() }}</div>
</section>
@endsection
