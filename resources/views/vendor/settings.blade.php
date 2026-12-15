@extends('layouts.app')

@section('title', 'GTB Vendor | Settings')

@section('content')
<section class="mx-auto w-[95%] max-w-5xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5 md:p-6">
        <h2 class="text-xl font-semibold text-[#E2D9D2]">Vendor Settings</h2>
        <p class="mt-1 text-sm text-[#A89C91]">Set up your personal and store profile details shown to shoppers.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('vendor.settings.update') }}" method="POST" class="mt-5 space-y-4">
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

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Tagline</label>
                    <input name="vendor_tagline" value="{{ old('vendor_tagline', $vendor->vendor_tagline) }}" placeholder="Short creative line about your brand" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Profile Image Path</label>
                    <input name="vendor_profile_image" value="{{ old('vendor_profile_image', $vendor->vendor_profile_image) }}" placeholder="img/vendor-avatar.jpg" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Bio</label>
                <textarea name="vendor_bio" rows="6" placeholder="Tell customers what makes your store unique..." class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">{{ old('vendor_bio', $vendor->vendor_bio) }}</textarea>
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
@endsection
