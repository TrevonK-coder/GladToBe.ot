@extends('layouts.app')

@section('title', 'GTB Customer | Address Book')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">Address Book</h1>
            <p class="mt-1 text-sm text-[#A89C91]">Manage multiple addresses and set your default shipping address.</p>
        </div>
        <a href="{{ route('customer.account') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Account</a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Add New Address</h2>
            <form action="{{ route('customer.addresses.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Label</label>
                        <input name="label" value="{{ old('label', 'Home') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Recipient Name</label>
                        <input name="recipient_name" required value="{{ old('recipient_name', auth()->user()->name) }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Phone</label>
                    <input name="phone" value="{{ old('phone') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Address Line 1</label>
                    <input name="address_line_1" required value="{{ old('address_line_1') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Address Line 2</label>
                    <input name="address_line_2" value="{{ old('address_line_2') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">City</label>
                        <input name="city" required value="{{ old('city') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Country</label>
                        <input name="country" value="Kenya" readonly class="h-10 w-full rounded-lg border border-[#312531] bg-[#191919] px-3 text-sm text-[#958A85]">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-[#ACA197]"><input type="checkbox" name="is_default" value="1" class="accent-[#E74F98]"> Set as default shipping address</label>
                <button class="lux-btn-primary rounded-lg px-4 py-2 text-sm">Save Address</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Saved Addresses</h2>
            <div class="mt-4 space-y-3">
                @forelse ($addresses as $address)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#E3DAD2]">{{ $address->label }} @if($address->is_default)<span class="ml-1 rounded-full border border-[#281F28] bg-[#132017] px-2 py-0.5 text-[10px] uppercase tracking-[0.08em] text-[#8EDB9C]">Default</span>@endif</p>
                            <div class="flex items-center gap-2">
                                @if (! $address->is_default)
                                    <form action="{{ route('customer.addresses.default', ['address' => $address->id]) }}" method="POST">@csrf<button class="text-[11px] text-[#CFC1B4] hover:text-[#DED4CB]">Make Default</button></form>
                                @endif
                                <form action="{{ route('customer.addresses.destroy', ['address' => $address->id]) }}" method="POST">@csrf @method('DELETE')<button class="text-[11px] text-[#d98f8f] hover:text-[#f2b9b9]">Delete</button></form>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-[#A19690]">{{ $address->recipient_name }} @if($address->phone)· {{ $address->phone }}@endif</p>
                        <p class="mt-1 text-xs text-[#BAAFA5]">{{ $address->address_line_1 }}@if($address->address_line_2), {{ $address->address_line_2 }}@endif</p>
                        <p class="mt-1 text-xs text-[#8B807B]">{{ $address->city }}, {{ $address->country }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#A89C91]">No saved addresses yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection
