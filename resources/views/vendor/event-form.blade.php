@extends('layouts.app')

@section('title', $event ? 'GTB Vendor | Edit Event' : 'GTB Vendor | Create Event')

@section('content')
<section class="mx-auto w-[95%] max-w-4xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-6">
        <h2 class="text-xl font-semibold text-[#F4E8C0]">{{ $event ? 'Edit Event' : 'Create Event' }}</h2>
        <p class="mt-1 text-sm text-[#BCA97D]">Build a premium event page with lineup, location, and ticket context.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">{{ $errors->first() }}</div>
        @endif

        <form action="{{ $event ? route('vendor.events.update', $event) : route('vendor.events.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            @if($event)
                @method('PUT')
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Event Title</label>
                    <input name="title" required value="{{ old('title', $event?->title) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Ticket Category</label>
                    <select name="category_id" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                        <option value="">Select category</option>
                        @foreach(($categories ?? collect()) as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $event?->category_id) === (int) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Start Date & Time</label>
                    <input type="datetime-local" name="start_at" value="{{ old('start_at', optional($event?->start_at)->format('Y-m-d\TH:i')) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">End Date & Time</label>
                    <input type="datetime-local" name="end_at" value="{{ old('end_at', optional($event?->end_at)->format('Y-m-d\TH:i')) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Location Name</label>
                    <input name="location_name" value="{{ old('location_name', $event?->location_name) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Address</label>
                    <input name="address" value="{{ old('address', $event?->address) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Latitude</label>
                    <input name="latitude" value="{{ old('latitude', $event?->latitude) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Longitude</label>
                    <input name="longitude" value="{{ old('longitude', $event?->longitude) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Capacity</label>
                    <input type="number" min="1" name="capacity" value="{{ old('capacity', $event?->capacity ?? 100) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Age Restriction</label>
                    <input name="age_restriction" value="{{ old('age_restriction', $event?->age_restriction) }}" placeholder="e.g. 18+" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Dress Code</label>
                    <input name="dress_code" value="{{ old('dress_code', $event?->dress_code) }}" class="h-11 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Artist Lineup</label>
                    <textarea name="artist_lineup" rows="3" class="w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">{{ old('artist_lineup', $event?->artist_lineup) }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Event Description</label>
                    <textarea name="description" rows="5" class="w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">{{ old('description', $event?->description) }}</textarea>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Banner Image</label>
                    <input type="file" name="banner" accept="image/*" class="block w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Gallery Images</label>
                    <input type="file" name="gallery_images[]" multiple accept="image/*" class="block w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-2 text-sm text-[#F7EFD8]">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">{{ $event ? 'Update Event' : 'Create Event' }}</button>
                <a href="{{ route('vendor.events.index') }}" class="lux-btn-secondary rounded-lg px-5 py-2 text-sm">Cancel</a>
            </div>
        </form>
    </div>
</section>
@endsection
