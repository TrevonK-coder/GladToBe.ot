@extends('layouts.app')

@section('title', 'GTB Superadmin | Pickup Locations')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('superadmin.partials.nav', [
        'title' => 'Pickup Locations',
        'subtitle' => 'Manage pickup points and city-based shipping fees across the platform.',
        'active' => 'pickup-locations',
    ])

    @php
        $feeRows = collect(old('city_fee_rows', ($cityFees ?? collect())->map(fn ($row) => ['city' => $row['city'], 'fee' => $row['fee']])->all()))
            ->values();
        $minimumRows = max(6, $feeRows->count());
    @endphp

    <div class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
        <h3 class="text-sm font-semibold uppercase tracking-[0.14em] text-[#BEB3A9]">City Shipping Fees</h3>
        <p class="mt-1 text-xs text-[#A99E95]">Set delivery fee per city. Checkout uses city match from customer address/input.</p>

        <form method="POST" action="{{ route('superadmin.pickup-locations.shipping-fees.update') }}" class="mt-3 space-y-3">
            @csrf

            <div class="grid gap-2 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-[11px] uppercase tracking-[0.12em] text-[#BAAFA5]">Default Fee (Fallback)</label>
                    <input type="number" min="0" name="default_shipping_fee" value="{{ old('default_shipping_fee', $defaultShippingFee) }}" class="h-9 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2]" placeholder="e.g. 300">
                </div>
            </div>

            <div class="grid gap-2 md:grid-cols-2">
                @for ($i = 0; $i < $minimumRows; $i++)
                    <div class="grid grid-cols-5 gap-2 rounded-lg border border-[#281F28] bg-[#111111] p-2">
                        <input name="city_fee_rows[{{ $i }}][city]" value="{{ data_get($feeRows, $i . '.city', '') }}" placeholder="City" class="col-span-3 h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]">
                        <input type="number" min="0" name="city_fee_rows[{{ $i }}][fee]" value="{{ data_get($feeRows, $i . '.fee', '') }}" placeholder="Fee" class="col-span-2 h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]">
                    </div>
                @endfor
            </div>

            <button class="lux-btn-primary rounded-lg px-4 py-2 text-xs">Save City Fees</button>
        </form>
    </div>

    <div class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
        <form method="POST" action="{{ route('superadmin.pickup-locations.store') }}" class="grid gap-2 md:grid-cols-12">
            @csrf
            <input name="name" value="{{ old('name') }}" placeholder="Location name" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-3" required>
            <input name="contact_phone" value="{{ old('contact_phone') }}" placeholder="Contact phone" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <input name="address_line_1" value="{{ old('address_line_1') }}" placeholder="Address line 1" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4" required>
            <label class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#BAAFA5] md:col-span-1">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="accent-[#E74F98]">
                Active
            </label>
            <button class="lux-btn-primary rounded-lg px-4 py-2 text-xs md:col-span-2">Save</button>

            <input name="address_line_2" value="{{ old('address_line_2') }}" placeholder="Address line 2 (optional)" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
            <input name="city" value="{{ old('city') }}" placeholder="City" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <input name="state" value="{{ old('state') }}" placeholder="State / County" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <input name="country" value="{{ old('country', 'Kenya') }}" placeholder="Country" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <input name="instructions" value="{{ old('instructions') }}" placeholder="Instructions (optional)" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-4">
            <input id="pickup_create_latitude" name="latitude" value="{{ old('latitude') }}" placeholder="Latitude" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <input id="pickup_create_longitude" name="longitude" value="{{ old('longitude') }}" placeholder="Longitude" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-2">
            <button type="button" id="pickup-create-use-location" class="rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#CFC1B4] md:col-span-2">Use My Location</button>
            <div id="pickup-create-map" class="h-56 rounded-lg border border-[#281F28] md:col-span-6"></div>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                    <th class="px-3 py-3">Name</th>
                    <th class="px-3 py-3">Address</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Created By</th>
                    <th class="px-3 py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($locations as $location)
                    <tr class="border-b border-[#1B161B] align-top text-[#D5CBC2]">
                        <td class="px-3 py-3 font-semibold">{{ $location->name }}</td>
                        <td class="px-3 py-3 text-xs text-[#A19690]">
                            {{ $location->address_line_1 }}
                            @if($location->address_line_2)
                                <span>, {{ $location->address_line_2 }}</span>
                            @endif
                            @if($location->city)
                                <span>, {{ $location->city }}</span>
                            @endif
                            @if($location->state)
                                <span>, {{ $location->state }}</span>
                            @endif
                            @if($location->country)
                                <span>, {{ $location->country }}</span>
                            @endif
                            @if($location->contact_phone)
                                <div class="mt-1">Phone: {{ $location->contact_phone }}</div>
                            @endif
                            @if($location->instructions)
                                <div class="mt-1 text-[11px]">{{ $location->instructions }}</div>
                            @endif
                            @if(!is_null($location->latitude) && !is_null($location->longitude))
                                <div class="mt-2">
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $location->latitude }},{{ $location->longitude }}" target="_blank" rel="noopener" class="text-[11px] text-[#CFC1B4] hover:text-[#DED4CB]">Get Google Maps Directions</a>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-xs">
                            <span class="rounded-full border px-2 py-0.5 {{ $location->is_active ? 'border-[#2d8a41]/40 bg-[#102015] text-[#9fdfae]' : 'border-[#4C3A4C] bg-[#161116] text-[#B1A294]' }}">{{ $location->is_active ? 'Active' : 'Inactive' }}</span>
                        </td>
                        <td class="px-3 py-3 text-xs text-[#A19690]">{{ optional($location->creator)->name ?: 'System' }}</td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap gap-2">
                                <details>
                                    <summary class="cursor-pointer rounded-lg border border-[#312531] bg-[#111111] px-2.5 py-1 text-xs text-[#C4B9B0]">Edit</summary>
                                    <form method="POST" action="{{ route('superadmin.pickup-locations.update', $location) }}" class="mt-2 grid w-[420px] max-w-[80vw] gap-2 rounded-lg border border-[#281F28] bg-[#111111] p-3">
                                        @csrf
                                        @method('PUT')
                                        <input name="name" value="{{ $location->name }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" required>
                                        <input name="contact_phone" value="{{ $location->contact_phone }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="Contact phone">
                                        <input name="address_line_1" value="{{ $location->address_line_1 }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" required>
                                        <input name="address_line_2" value="{{ $location->address_line_2 }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="Address line 2">
                                        <div class="grid grid-cols-3 gap-2">
                                            <input name="city" value="{{ $location->city }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="City">
                                            <input name="state" value="{{ $location->state }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="State">
                                            <input name="country" value="{{ $location->country }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="Country">
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <input name="latitude" value="{{ $location->latitude }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="Latitude">
                                            <input name="longitude" value="{{ $location->longitude }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="Longitude">
                                        </div>
                                        <input name="instructions" value="{{ $location->instructions }}" class="h-8 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" placeholder="Instructions">
                                        <label class="inline-flex items-center gap-2 text-xs text-[#A89C91]"><input type="checkbox" name="is_active" value="1" @checked($location->is_active) class="accent-[#E74F98]"> Active</label>
                                        <button class="rounded border border-[#E74F98]/40 bg-[#161116] px-3 py-1.5 text-xs font-semibold text-[#CEC0B3]">Save changes</button>
                                    </form>
                                </details>

                                <form method="POST" action="{{ route('superadmin.pickup-locations.destroy', $location) }}" onsubmit="return confirm('Delete this pickup location?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg border border-[#B22222]/50 px-2.5 py-1 text-xs text-[#F2B9B9]">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-6 text-center text-[#A89C91]">No pickup locations created yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const latInput = document.getElementById('pickup_create_latitude');
    const lngInput = document.getElementById('pickup_create_longitude');
    const mapContainer = document.getElementById('pickup-create-map');
    const useLocationBtn = document.getElementById('pickup-create-use-location');

    if (!latInput || !lngInput || !mapContainer || typeof L === 'undefined') {
        return;
    }

    const defaultLat = parseFloat(latInput.value || '-1.286389');
    const defaultLng = parseFloat(lngInput.value || '36.817223');
    const map = L.map(mapContainer).setView([defaultLat, defaultLng], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

    const syncInputs = (lat, lng) => {
        latInput.value = Number(lat).toFixed(7);
        lngInput.value = Number(lng).toFixed(7);
    };

    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        syncInputs(pos.lat, pos.lng);
    });

    map.on('click', (event) => {
        marker.setLatLng(event.latlng);
        syncInputs(event.latlng.lat, event.latlng.lng);
    });

    useLocationBtn?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            return;
        }
        navigator.geolocation.getCurrentPosition((position) => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            marker.setLatLng([lat, lng]);
            map.setView([lat, lng], 14);
            syncInputs(lat, lng);
        });
    });
})();
</script>
@endsection
