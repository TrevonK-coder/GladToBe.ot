@extends('layouts.app')

@section('title', 'GTB Vendor | Shipping')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('vendor.partials.nav')

    <div class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Pickup Location Setup</h2>
        <p class="mt-1 text-sm text-[#A89C91]">Choose one or more admin-managed pickup locations, or switch to your own custom pickup location.</p>

        <form action="{{ route('vendor.shipping.profile.update') }}" method="POST" class="mt-4 grid gap-3 md:grid-cols-12">
            @csrf
            <label class="inline-flex items-center gap-2 text-xs text-[#BAAFA5] md:col-span-12">
                <input type="checkbox" name="use_custom_pickup" value="1" @checked(old('use_custom_pickup', $shippingProfile->use_custom_pickup)) class="accent-[#E74F98]">
                Use my own custom pickup only
            </label>

            @php
                $selectedPickupLocationIds = collect(old('pickup_location_ids', $selectedPickupLocationIds ?? []))
                    ->map(fn ($id) => (int) $id)
                    ->all();
            @endphp

            <div class="md:col-span-6">
                <label class="mb-1 block text-[11px] uppercase tracking-[0.14em] text-[#BAAFA5]">Managed Pickup Locations (multi-select)</label>
                <select name="pickup_location_ids[]" multiple size="5" class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-xs text-[#EDE7E2]">
                    @foreach($pickupLocations as $location)
                        <option value="{{ $location->id }}" @selected(in_array((int) $location->id, $selectedPickupLocationIds, true))>
                            {{ $location->name }}@if($location->city) - {{ $location->city }}@endif
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] text-[#8B807B]">Hold `Ctrl` (Windows) to select multiple locations.</p>
            </div>

            <input name="custom_pickup_name" value="{{ old('custom_pickup_name', $shippingProfile->custom_pickup_name) }}" placeholder="Custom pickup name" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
            <input name="custom_contact_phone" value="{{ old('custom_contact_phone', $shippingProfile->custom_contact_phone) }}" placeholder="Custom pickup phone" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">

            <input name="custom_address_line_1" value="{{ old('custom_address_line_1', $shippingProfile->custom_address_line_1) }}" placeholder="Custom pickup address line 1" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-6">
            <input name="custom_address_line_2" value="{{ old('custom_address_line_2', $shippingProfile->custom_address_line_2) }}" placeholder="Custom pickup address line 2" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-6">

            <input name="custom_city" value="{{ old('custom_city', $shippingProfile->custom_city) }}" placeholder="City" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
            <input name="custom_state" value="{{ old('custom_state', $shippingProfile->custom_state) }}" placeholder="State / County" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
            <input name="custom_country" value="{{ old('custom_country', $shippingProfile->custom_country) }}" placeholder="Country" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
            <input name="custom_instructions" value="{{ old('custom_instructions', $shippingProfile->custom_instructions) }}" placeholder="Pickup instructions" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
            <input name="custom_latitude" value="{{ old('custom_latitude', $shippingProfile->custom_latitude) }}" placeholder="Custom pickup latitude" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
            <input name="custom_longitude" value="{{ old('custom_longitude', $shippingProfile->custom_longitude) }}" placeholder="Custom pickup longitude" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3">
            <div class="text-[11px] text-[#8B807B] md:col-span-6">Tip: set custom pickup coordinates so customers can open Google Maps directions from their order page.</div>

            <button class="lux-btn-primary rounded-lg px-4 py-2 text-xs md:col-span-3">Save Pickup Setup</button>
        </form>
    </div>

    <div class="mb-5 overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <div class="border-b border-[#281F28] px-5 py-4">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Create Shipments From Orders</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Create one shipment per active order, then update status as delivery progresses.</p>
        </div>

        <table class="min-w-full text-left text-sm">
            <thead class="bg-[#121212] text-xs uppercase tracking-[0.16em] text-[#8B807B]">
                <tr>
                    <th class="px-5 py-3">Order #</th>
                    <th class="px-5 py-3">Customer</th>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Order Status</th>
                    <th class="px-5 py-3">Shipment</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-t border-[#2a2a2a] align-top">
                        <td class="px-5 py-3 font-medium text-[#E2D9D2]">{{ $order->order_number }}</td>
                        <td class="px-5 py-3 text-[#BAAFA5]">{{ $order->customer_name }}<div class="text-xs text-[#8B807B]">{{ $order->customer_email }}</div></td>
                        <td class="px-5 py-3 text-[#BAAFA5]">{{ optional($order->product)->name ?: 'Deleted Product' }}</td>
                        <td class="px-5 py-3"><span class="rounded-full border border-[#312531] bg-[#111111] px-2.5 py-1 text-xs uppercase text-[#C4B9B0]">{{ $order->status }}</span></td>
                        <td class="px-5 py-3">
                            @if($order->shipment)
                                <span class="rounded-full border border-[#2d8a41]/40 bg-[#102015] px-2.5 py-1 text-xs uppercase text-[#9fdfae]">Created</span>
                            @else
                                <form action="{{ route('vendor.shipping.create', $order) }}" method="POST" class="grid gap-2 md:grid-cols-12">
                                    @csrf
                                    <input name="courier_name" placeholder="Courier" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-3">
                                    <input name="courier_phone" placeholder="Courier phone" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-3">
                                    <input name="tracking_number" placeholder="Tracking #" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-2">
                                    <input type="datetime-local" name="estimated_delivery_at" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-3">
                                    <button class="rounded border border-[#E74F98]/40 bg-[#161116] px-2 py-1 text-[11px] font-semibold text-[#CEC0B3] md:col-span-1">Create</button>
                                    <input name="notes" placeholder="Notes" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-12">
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-[#A89C91]">No active orders ready for shipping.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <div class="border-b border-[#281F28] px-5 py-4">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Shipment Tracking & Delivery Lifecycle</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Every status change here sends customer communication until delivery is complete.</p>
        </div>

        <table class="min-w-full text-left text-sm">
            <thead class="bg-[#121212] text-xs uppercase tracking-[0.16em] text-[#8B807B]">
                <tr>
                    <th class="px-5 py-3">Order #</th>
                    <th class="px-5 py-3">Tracking</th>
                    <th class="px-5 py-3">Pickup</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Update</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr class="border-t border-[#2a2a2a] align-top">
                        <td class="px-5 py-3 font-medium text-[#E2D9D2]">{{ optional($shipment->order)->order_number ?: ('#' . $shipment->vendor_order_id) }}</td>
                        <td class="px-5 py-3 text-[#BAAFA5]">
                            <div>{{ $shipment->tracking_number ?: 'No tracking number' }}</div>
                            <div class="text-xs text-[#8B807B]">{{ $shipment->courier_name ?: 'No courier' }}</div>
                        </td>
                        <td class="px-5 py-3 text-[#BAAFA5]">
                            <div>{{ $shipment->pickup_name ?: 'N/A' }}</div>
                            <div class="text-xs text-[#8B807B]">{{ $shipment->pickup_city ?: 'City not set' }}</div>
                        </td>
                        <td class="px-5 py-3">
                            <span class="rounded-full border border-[#312531] bg-[#111111] px-2.5 py-1 text-xs uppercase text-[#C4B9B0]">{{ str_replace('_', ' ', $shipment->status) }}</span>
                            @if($shipment->last_customer_notified_at)
                                <div class="mt-1 text-[11px] text-[#8B807B]">Customer notified: {{ $shipment->last_customer_notified_status }} at {{ $shipment->last_customer_notified_at->format('d M Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <form action="{{ route('vendor.shipping.update', $shipment) }}" method="POST" class="grid gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <select name="status" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-3">
                                    @foreach($shipmentStatuses as $status)
                                        <option value="{{ $status }}" @selected($shipment->status === $status)>{{ strtoupper(str_replace('_', ' ', $status)) }}</option>
                                    @endforeach
                                </select>
                                <input name="current_location" value="{{ $shipment->current_location }}" placeholder="Current location" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-3">
                                <input name="courier_name" value="{{ $shipment->courier_name }}" placeholder="Courier" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-2">
                                <input name="courier_phone" value="{{ $shipment->courier_phone }}" placeholder="Courier phone" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-2">
                                <input name="tracking_number" value="{{ $shipment->tracking_number }}" placeholder="Tracking #" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-2">
                                <input type="datetime-local" name="estimated_delivery_at" value="{{ old('estimated_delivery_at', optional($shipment->estimated_delivery_at)->format('Y-m-d\TH:i')) }}" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-4">
                                <input name="notes" value="{{ $shipment->notes }}" placeholder="Delivery notes" class="h-8 rounded border border-[#312531] bg-[#111111] px-2 text-[11px] text-[#EDE7E2] md:col-span-6">
                                <button class="rounded border border-[#E74F98]/40 bg-[#161116] px-2 py-1 text-[11px] font-semibold text-[#CEC0B3] md:col-span-2">Update Shipment</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-[#A89C91]">No shipments yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
