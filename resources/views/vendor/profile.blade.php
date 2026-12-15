@extends('layouts.app')

@section('title', 'GTB Vendor | Profile')

@section('content')
<section class="mx-auto w-[95%] max-w-5xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5 md:p-6">
        <h2 class="text-xl font-semibold text-[#E2D9D2]">Profile</h2>
        <p class="mt-1 text-sm text-[#A89C91]">Manage your store profile, cover photo, and profile photo shown to customers.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('vendor.profile.update') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Full Name</label>
                    <input name="name" required value="{{ old('name', $vendor->name) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Store Name</label>
                    <input name="vendor_store_name" required value="{{ old('vendor_store_name', $vendor->vendor_store_name) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Username</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-[#8B807B]">@</span>
                    <input name="vendor_username" value="{{ old('vendor_username', $vendor->vendor_username) }}" placeholder="your_store_username" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] pl-8 pr-3 text-sm text-[#EDE7E2]">
                </div>
                <p class="mt-1 text-xs text-[#8B807B]">Use letters, numbers, dots, and underscores only.</p>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Shop Location</label>
                <input name="vendor_shop_location" value="{{ old('vendor_shop_location', $vendor->vendor_shop_location) }}" placeholder="City, estate, mall, or area" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                <div class="mt-3 grid gap-3 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-[11px] uppercase tracking-[0.14em] text-[#8B807B]">Shop Latitude</label>
                        <input id="vendor_shop_latitude" name="vendor_shop_latitude" value="{{ old('vendor_shop_latitude', $vendor->vendor_shop_latitude) }}" placeholder="-1.286389" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2]">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] uppercase tracking-[0.14em] text-[#8B807B]">Shop Longitude</label>
                        <input id="vendor_shop_longitude" name="vendor_shop_longitude" value="{{ old('vendor_shop_longitude', $vendor->vendor_shop_longitude) }}" placeholder="36.817223" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2]">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="button" id="vendor-shop-use-location" class="h-10 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#CFC1B4]">Use My Location</button>
                        @if(!is_null($vendor->vendor_shop_latitude) && !is_null($vendor->vendor_shop_longitude))
                            <a href="https://www.google.com/maps?q={{ $vendor->vendor_shop_latitude }},{{ $vendor->vendor_shop_longitude }}" target="_blank" rel="noopener" class="h-10 rounded-lg border border-[#312531] bg-[#111111] px-3 py-2.5 text-xs text-[#CFC1B4]">Open in Google Maps</a>
                        @endif
                    </div>
                </div>
                <p class="mt-2 text-xs text-[#8B807B]">Pin your shop on the map so buyers can open Google Maps directions.</p>
                <div id="vendor-shop-map" class="mt-3 h-64 w-full rounded-lg border border-[#281F28]"></div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Business Phone</label>
                    <input name="phone" value="{{ old('phone', $vendor->phone) }}" placeholder="2547XXXXXXXX" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Country</label>
                    <input name="country" value="{{ old('country', $vendor->country) }}" placeholder="Country" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Address Line 1</label>
                    <input name="address_line_1" value="{{ old('address_line_1', $vendor->address_line_1) }}" placeholder="Street / building" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">City</label>
                    <input name="city" value="{{ old('city', $vendor->city) }}" placeholder="City" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Address Line 2</label>
                <input name="address_line_2" value="{{ old('address_line_2', $vendor->address_line_2) }}" placeholder="Suite / floor / unit (optional)" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Profile Photo Upload</label>
                    <input type="file" name="vendor_profile_image_file" accept="image/*" class="block w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">PNG, JPG, WEBP up to 4MB.</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Cover Photo Upload</label>
                    <input type="file" name="vendor_cover_image_file" accept="image/*" class="block w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">PNG, JPG, WEBP up to 6MB.</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <p class="mb-2 text-xs uppercase tracking-[0.14em] text-[#BAAFA5]">Current Profile Photo</p>
                    <img src="{{ $vendor->vendor_profile_image ? asset($vendor->vendor_profile_image) : asset('img/header1.webp') }}" alt="Profile" class="h-24 w-24 rounded-full object-cover">
                </div>
                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <p class="mb-2 text-xs uppercase tracking-[0.14em] text-[#BAAFA5]">Current Cover Photo</p>
                    <img src="{{ $vendor->vendor_cover_image ? asset($vendor->vendor_cover_image) : asset('img/header2.webp') }}" alt="Cover" class="h-24 w-full rounded-lg object-cover">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Tagline</label>
                <input name="vendor_tagline" value="{{ old('vendor_tagline', $vendor->vendor_tagline) }}" placeholder="Short creative line about your brand" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Bio</label>
                <textarea name="vendor_bio" rows="5" placeholder="Tell customers what makes your store unique..." class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">{{ old('vendor_bio', $vendor->vendor_bio) }}</textarea>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Instagram</label>
                    <input name="vendor_instagram" value="{{ old('vendor_instagram', $vendor->vendor_instagram) }}" placeholder="@yourhandle" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">WhatsApp</label>
                    <input name="vendor_whatsapp" value="{{ old('vendor_whatsapp', $vendor->vendor_whatsapp) }}" placeholder="2547XXXXXXXX" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Website</label>
                    <input name="vendor_website" value="{{ old('vendor_website', $vendor->vendor_website) }}" placeholder="https://yourstore.com" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save Profile</button>
                <a href="{{ route('vendors.show', ['slug' => auth()->user()->vendorProfileSlug()]) }}" class="lux-btn-secondary rounded-lg px-5 py-2 text-sm">Preview Public Profile</a>
            </div>
        </form>
    </div>
</section>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const latInput = document.getElementById('vendor_shop_latitude');
    const lngInput = document.getElementById('vendor_shop_longitude');
    const mapContainer = document.getElementById('vendor-shop-map');
    const useLocationBtn = document.getElementById('vendor-shop-use-location');

    if (!latInput || !lngInput || !mapContainer || typeof L === 'undefined') {
        return;
    }

    const defaultLat = parseFloat(latInput.value || '-1.286389');
    const defaultLng = parseFloat(lngInput.value || '36.817223');
    const map = L.map(mapContainer).setView([defaultLat, defaultLng], 12);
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
