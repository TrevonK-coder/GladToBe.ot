@extends('layouts.app')

@section('title', 'GTB Marketplace | Become a Vendor')
@section('meta_description', 'Join GTB (Glad To Be) as a vendor to sell underground music merchandise, streetwear, collectibles, and event culture products in a community-driven marketplace.')
@section('meta_keywords', 'vendor signup, underground music marketplace seller, streetwear vendor platform, artist merchandise seller, GTB vendor registration')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="grid items-start gap-8 lg:grid-cols-2">
        <div>
            <p class="inline-flex rounded-full border border-[#E74F98]/35 bg-[#110C11]/70 px-4 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-[#F19AC4]">Underground Vendor Onboarding</p>
            <h1 class="mt-4 text-5xl font-extrabold leading-tight text-white">Sell Music Culture Products on GTB</h1>
            <p class="mt-5 text-[#B7ABA1]">Launch your storefront for underground music merchandise, streetwear, artist collectibles, and event-driven drops.</p>

            <ul class="mt-6 space-y-3 text-sm text-[#C5BAB1]">
                <li class="rounded-2xl border border-[#E74F98]/20 bg-[#0f0f0f]/80 px-4 py-3">Reach fans of hip hop, drill, and underground scenes.</li>
                <li class="rounded-2xl border border-[#E74F98]/20 bg-[#0f0f0f]/80 px-4 py-3">Sell physical and digital culture products in one dashboard.</li>
                <li class="rounded-2xl border border-[#E74F98]/20 bg-[#0f0f0f]/80 px-4 py-3">Get discovered through GTB marketplace and vendor profile pages.</li>
            </ul>
        </div>

        <div class="rounded-2xl border border-[#281F28] bg-[#101010] p-6 md:p-8">
            <h2 class="text-2xl font-bold text-[#E5DED7]">Vendor Registration</h2>
            <p class="mt-2 text-sm text-[#ABA198]">Submit your store details and pickup setup. Accounts stay pending until admin approval.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('vendor.register.store') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Full Name</label>
                        <input name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Business Email</label>
                        <input name="email" type="email" value="{{ old('email', auth()->user()->email ?? '') }}" required class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                    </div>
                </div>

                @guest
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm text-[#C4B9B0]">Password</label>
                            <input name="password" type="password" required class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm text-[#C4B9B0]">Confirm Password</label>
                            <input name="password_confirmation" type="password" required class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        </div>
                    </div>
                @endguest

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Store Name</label>
                        <input name="vendor_store_name" value="{{ old('vendor_store_name', auth()->user()->vendor_store_name ?? '') }}" required class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Shop Location</label>
                        <input name="vendor_shop_location" value="{{ old('vendor_shop_location', auth()->user()->vendor_shop_location ?? '') }}" required class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Phone</label>
                        <input name="phone" value="{{ old('phone', auth()->user()->phone ?? '') }}" class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none" placeholder="2547XXXXXXXX">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">WhatsApp</label>
                        <input name="vendor_whatsapp" value="{{ old('vendor_whatsapp', auth()->user()->vendor_whatsapp ?? '') }}" class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none" placeholder="2547XXXXXXXX">
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Instagram</label>
                        <input name="vendor_instagram" value="{{ old('vendor_instagram', auth()->user()->vendor_instagram ?? '') }}" class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none" placeholder="@yourhandle">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Website</label>
                        <input name="vendor_website" value="{{ old('vendor_website', auth()->user()->vendor_website ?? '') }}" class="h-11 w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none" placeholder="https://yourbrand.com">
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm text-[#C4B9B0]">Brand Bio</label>
                    <textarea name="vendor_bio" rows="4" class="w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 py-3 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none" placeholder="Tell buyers what your store represents.">{{ old('vendor_bio', auth()->user()->vendor_bio ?? '') }}</textarea>
                </div>

                <div class="rounded-xl border border-[#E74F98]/20 bg-[#0f0f0f]/80 p-4">
                    <h3 class="text-sm font-semibold uppercase tracking-[0.16em] text-[#C4B9B0]">Pickup Setup</h3>
                    <label class="mt-3 inline-flex items-center gap-2 text-xs text-[#C4B9B0]">
                        <input type="checkbox" name="use_custom_pickup" value="1" @checked(old('use_custom_pickup')) class="accent-[#E74F98]">
                        Use my own custom pickup location only
                    </label>

                    <div class="mt-3">
                        <label class="mb-2 block text-sm text-[#C4B9B0]">Admin Pickup Locations (multiple)</label>
                        <select name="pickup_location_ids[]" multiple size="5" class="w-full rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 py-3 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                            @foreach(($pickupLocations ?? collect()) as $location)
                                <option value="{{ $location->id }}" @selected(in_array((int) $location->id, collect(old('pickup_location_ids', []))->map(fn ($id) => (int) $id)->all(), true))>
                                    {{ $location->name }}@if($location->city) - {{ $location->city }}@endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-3 grid gap-3 md:grid-cols-2">
                        <input name="custom_pickup_name" value="{{ old('custom_pickup_name') }}" placeholder="Custom pickup name" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        <input name="custom_contact_phone" value="{{ old('custom_contact_phone') }}" placeholder="Custom pickup phone" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        <input name="custom_address_line_1" value="{{ old('custom_address_line_1') }}" placeholder="Custom pickup address line 1" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none md:col-span-2">
                        <input name="custom_city" value="{{ old('custom_city') }}" placeholder="Custom city" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        <input name="custom_country" value="{{ old('custom_country') }}" placeholder="Custom country" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        <input name="custom_latitude" value="{{ old('custom_latitude') }}" placeholder="Custom pickup latitude" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                        <input name="custom_longitude" value="{{ old('custom_longitude') }}" placeholder="Custom pickup longitude" class="h-11 rounded-xl border border-[#E74F98]/30 bg-[#0a0a0a] px-4 text-sm text-[#E6DFD8] focus:border-[#B22222] focus:outline-none">
                    </div>
                </div>

                <label class="flex items-start gap-2 rounded-lg border border-[#281F28] bg-[#0d0d0d] px-3 py-2 text-xs text-[#BAAFA5]">
                    <input type="checkbox" name="terms_consent" value="1" @checked(old('terms_consent')) class="mt-0.5 accent-[#E74F98]">
                    <span>
                        I agree to the
                        <a href="{{ route('legal.terms') }}" target="_blank" class="text-[#CFC1B4] underline">Terms of Service</a>
                        and
                        <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#CFC1B4] underline">Privacy Policy</a>,
                        and confirm submitted vendor/business details are accurate.
                    </span>
                </label>

                <button class="lux-btn-primary mt-2 w-full" type="submit">Submit Vendor Registration</button>
            </form>
        </div>
    </div>
</section>
@endsection
