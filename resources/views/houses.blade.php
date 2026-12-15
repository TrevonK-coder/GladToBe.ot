@extends('layouts.app')

@section('title', 'Houses | Glad To Be')
@section('meta_description', 'The houses of Glad To Be: the Glad To Be house line and the stores of the family behind it. Bring your brand home.')
@section('meta_image', asset('img/header1.jpg'))

@section('content')
{{-- Hero --}}
<section class="relative mx-auto w-[92%] max-w-7xl pt-8 md:pt-14">
    <span class="blackletter pointer-events-none absolute -right-2 top-0 select-none text-[8rem] leading-none text-white/[0.04] md:text-[16rem]">GB</span>
    <p class="kicker">The houses</p>
    <h1 class="poster mt-2 max-w-3xl text-6xl text-[#F5F1EA] md:text-8xl">One roof. <span class="text-[#EA61A3]">Many houses.</span></h1>
    <p class="mt-4 max-w-xl text-[15px] text-[#A99E95]">Glad To Be is the home for merch made by the people around it. Every house is its own store, with its own pieces and its own voice.</p>
</section>

{{-- The house line --}}
<section class="reveal mx-auto mt-10 w-[92%] max-w-7xl">
    <div class="relative overflow-hidden rounded-3xl border border-[#281F28] bg-[#101010]">
        <div class="grid md:grid-cols-2">
            <div class="relative aspect-[4/3] md:aspect-auto">
                <img src="{{ asset('img/header1.webp') }}" alt="Glad To Be house line" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-[#0B0A0C] via-transparent to-transparent md:bg-gradient-to-r md:from-transparent md:via-transparent md:to-[#101010]"></div>
            </div>
            <div class="relative p-6 md:p-10">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EA61A3] px-3 py-1 text-[11px] font-extrabold uppercase tracking-[0.2em] text-[#0B0A0C]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#0B0A0C]"></span> Open
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#8B807B]">The house line</span>
                </div>
                <h2 class="blackletter mt-4 text-5xl text-[#F5F1EA] md:text-6xl">Glad To Be</h2>
                <p class="mt-3 max-w-md text-[15px] text-[#A99E95]">Glad To Be Free tees, crews and drops from the house itself. Where it all started.</p>
                @if ($houseLine)
                    <a href="{{ route('vendors.show', ['slug' => $houseLine->vendorProfileSlug()]) }}" class="mt-6 inline-flex h-12 items-center rounded-full bg-[#EA61A3] px-7 text-sm font-bold text-[#0B0A0C] transition hover:bg-[#E74F98]">Shop the house line</a>
                @else
                    <a href="{{ route('shop') }}" class="mt-6 inline-flex h-12 items-center rounded-full bg-[#EA61A3] px-7 text-sm font-bold text-[#0B0A0C] transition hover:bg-[#E74F98]">Shop the house line</a>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- The family --}}
<section class="reveal mx-auto mt-14 w-[92%] max-w-7xl">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="kicker">The family</p>
            <h2 class="poster mt-1 text-4xl text-[#F5F1EA] md:text-6xl">Houses on the way</h2>
        </div>
        <p class="hidden max-w-xs text-right text-sm text-[#8B807B] md:block">Each house opens the day its first pieces go live.</p>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($members as $member)
            @php $tag = $member['live'] ? 'a' : 'div'; @endphp
            <{{ $tag }}
                @if ($member['live']) href="{{ $member['url'] }}" @endif
                class="group relative flex flex-col overflow-hidden rounded-2xl border p-4 transition {{ $member['live'] ? 'border-[#EA61A3]/50 bg-[#141014] hover:border-[#EA61A3]' : 'border-[#281F28] bg-[#101010]' }}"
            >
                <div class="flex aspect-square w-full items-center justify-center rounded-xl {{ $member['live'] ? 'bg-[#EA61A3] text-[#0B0A0C]' : 'border border-dashed border-[#3A2C39] text-[#EA61A3]/70' }}">
                    <span class="poster text-5xl leading-none md:text-6xl">{{ $member['initials'] }}</span>
                </div>
                <p class="mt-3 truncate text-[15px] font-bold text-[#F5F1EA]">{{ $member['name'] }}</p>
                <p class="truncate text-xs text-[#8B807B]">{{ $member['title'] ?? 'Glad To Be family' }}</p>
                @if ($member['live'])
                    <span class="mt-3 inline-flex w-fit items-center rounded-full bg-[#EA61A3] px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.18em] text-[#0B0A0C]">Open now</span>
                @else
                    <span class="mt-3 inline-flex w-fit items-center rounded-full border border-[#3A2C39] px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-[#A99E95]">Coming soon</span>
                @endif
            </{{ $tag }}>
        @endforeach
    </div>
    <p class="mt-3 text-sm text-[#8B807B] md:hidden">Each house opens the day its first pieces go live.</p>
</section>

{{-- Bring your brand home --}}
<section class="reveal mx-auto mt-16 w-[92%] max-w-7xl" id="apply">
    <div class="relative overflow-hidden rounded-3xl bg-[#EA61A3] p-6 text-[#0B0A0C] md:p-12">
        <span class="blackletter pointer-events-none absolute -right-4 -top-6 select-none text-[9rem] leading-none text-black/10 md:text-[14rem]">GB</span>
        <div class="relative grid gap-8 md:grid-cols-2">
            <div>
                <p class="text-[11px] font-extrabold uppercase tracking-[0.32em]">For brands</p>
                <h2 class="poster mt-2 text-5xl md:text-7xl">Bring your brand home.</h2>
                <p class="mt-3 max-w-md text-[15px] font-medium">Make merch in Kenya or Canada? Tell us about it. We read every application and reply by email.</p>
                <p class="mt-4 max-w-md text-sm font-medium text-black/70">Want to sell straight away? <a href="{{ route('vendor.register') }}" class="font-bold underline underline-offset-4">Open a store</a> instead.</p>
            </div>

            <div class="rounded-2xl bg-[#0B0A0C] p-5 text-[#F5F1EA] md:p-6">
                @if (session('house_applied'))
                    <div class="flex h-full flex-col justify-center py-6 text-center">
                        <p class="poster text-4xl text-[#EA61A3]">Got it.</p>
                        <p class="mt-2 text-sm text-[#A99E95]">Your application is in. We'll get back to you by email.</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('houses.apply') }}" class="space-y-3">
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        @php
                            $field = 'w-full rounded-xl border border-[#2E232E] bg-[#121014] px-4 py-3 text-[15px] text-[#F5F1EA] placeholder:text-[#6F6560] focus:border-[#EA61A3] focus:outline-none';
                        @endphp

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="brand_name" class="mb-1 block text-xs font-bold uppercase tracking-[0.14em] text-[#A99E95]">Brand name</label>
                                <input id="brand_name" name="brand_name" value="{{ old('brand_name') }}" required maxlength="120" class="{{ $field }}">
                                @error('brand_name') <p class="mt-1 text-xs text-[#FF8FB8]">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="contact_name" class="mb-1 block text-xs font-bold uppercase tracking-[0.14em] text-[#A99E95]">Your name</label>
                                <input id="contact_name" name="contact_name" value="{{ old('contact_name', auth()->user()?->name) }}" required maxlength="120" class="{{ $field }}">
                                @error('contact_name') <p class="mt-1 text-xs text-[#FF8FB8]">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="email" class="mb-1 block text-xs font-bold uppercase tracking-[0.14em] text-[#A99E95]">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required maxlength="255" class="{{ $field }}">
                            @error('email') <p class="mt-1 text-xs text-[#FF8FB8]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="socials" class="mb-1 block text-xs font-bold uppercase tracking-[0.14em] text-[#A99E95]">Socials</label>
                            <input id="socials" name="socials" value="{{ old('socials') }}" maxlength="500" placeholder="@yourbrand on Instagram, TikTok…" class="{{ $field }}">
                            @error('socials') <p class="mt-1 text-xs text-[#FF8FB8]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="makes" class="mb-1 block text-xs font-bold uppercase tracking-[0.14em] text-[#A99E95]">What you make</label>
                            <textarea id="makes" name="makes" rows="3" required maxlength="1500" placeholder="Tees, caps, prints, cooking gear…" class="{{ $field }}">{{ old('makes') }}</textarea>
                            @error('makes') <p class="mt-1 text-xs text-[#FF8FB8]">{{ $message }}</p> @enderror
                        </div>

                        <fieldset>
                            <legend class="mb-1 block text-xs font-bold uppercase tracking-[0.14em] text-[#A99E95]">Where you are</legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (['KE' => 'Kenya', 'CA' => 'Canada'] as $code => $label)
                                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-[#2E232E] bg-[#121014] px-4 py-3 text-sm font-bold has-[:checked]:border-[#EA61A3] has-[:checked]:text-[#EA61A3]">
                                        <input type="radio" name="region" value="{{ $code }}" class="sr-only" required @checked(old('region', 'KE') === $code)>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @error('region') <p class="mt-1 text-xs text-[#FF8FB8]">{{ $message }}</p> @enderror
                        </fieldset>

                        <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-full bg-[#EA61A3] text-sm font-bold text-[#0B0A0C] transition hover:bg-[#E74F98]">Send application</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
