@extends('layouts.app')

@section('title', 'GTB Superadmin | House Applications')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'House Applications',
        'subtitle' => 'Brands that asked to join Glad To Be from the Houses page. Reply by email, then set the status.',
        'active' => 'house-applications',
    ])

    @if (session('success'))
        <div class="rounded-xl border border-[#E74F98]/40 bg-[#E74F98]/10 px-4 py-3 text-sm text-[#F5D6E6]">{{ session('success') }}</div>
    @endif

    <div class="space-y-3">
        @forelse ($applications as $application)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-lg font-semibold text-[#E2D9D2]">{{ $application->brand_name }}
                            <span class="ml-2 rounded-full border border-[#312531] px-2 py-0.5 text-[10px] uppercase tracking-[0.14em] text-[#A89C91]">{{ $application->region === 'CA' ? 'Canada' : 'Kenya' }}</span>
                        </p>
                        <p class="mt-1 text-sm text-[#A89C91]">{{ $application->contact_name }} · <a href="mailto:{{ $application->email }}" class="text-[#E74F98] hover:underline">{{ $application->email }}</a></p>
                        @if ($application->socials)
                            <p class="mt-1 break-words text-sm text-[#8B807B]">{{ $application->socials }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('superadmin.house-applications.update', $application) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-lg border border-[#312531] bg-[#101010] px-3 py-1.5 text-sm text-[#D4C7BB]" onchange="this.form.submit()">
                            @foreach (\App\Models\HouseApplication::STATUSES as $status)
                                <option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="rounded-lg border border-[#312531] px-3 py-1.5 text-sm text-[#D4C7BB]">Save</button></noscript>
                    </form>
                </div>
                <p class="mt-3 whitespace-pre-line text-sm text-[#D4C7BB]">{{ $application->makes }}</p>
                <p class="mt-2 text-[11px] text-[#7E7570]">Sent {{ $application->created_at?->diffForHumans() }}</p>
            </div>
        @empty
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-6 text-center text-sm text-[#8B807B]">No applications yet.</div>
        @endforelse
    </div>

    {{ $applications->links() }}
</section>
@endsection
