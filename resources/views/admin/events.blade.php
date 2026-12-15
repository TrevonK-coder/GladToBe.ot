@extends('layouts.app')

@section('title', 'GTB Admin | Events')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Events',
        'subtitle' => 'Approve, cancel, and audit vendor events and ticket activity.',
        'active' => 'events',
    ])

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <div class="mb-5 grid gap-4 xl:grid-cols-12">
            <form method="POST" action="{{ route('admin.event-categories.store') }}" class="rounded-lg border border-[#281F28] bg-[#111111] p-4 xl:col-span-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Create Ticket Category</p>
                <p class="mt-1 text-xs text-[#A89C91]">Use concise names (2 to 120 characters), for example: Concerts, Festivals, Club Nights.</p>
                <div class="mt-2 flex gap-2">
                    <input name="name" placeholder="Add category (e.g. Concerts)" class="h-9 flex-1 rounded-lg border border-[#312531] bg-[#0f0f0f] px-3 text-xs text-[#EDE7E2]" minlength="2" maxlength="120" required>
                    <button class="inline-flex min-w-[86px] items-center justify-center rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 text-xs font-semibold text-[#CEC0B3]" :disabled="submitting" :class="submitting ? 'opacity-60 cursor-not-allowed' : ''" x-text="submitting ? 'Saving...' : 'Add'"></button>
                </div>
                @error('name')
                    <p class="mt-2 text-xs text-[#F2B9B9]">{{ $message }}</p>
                @enderror
                @error('event_category')
                    <p class="mt-2 text-xs text-[#F2B9B9]">{{ $message }}</p>
                @enderror
            </form>

            <div class="rounded-lg border border-[#281F28] bg-[#111111] p-4 xl:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Manage Existing Categories</p>
                    <span class="rounded-full border border-[#312531] bg-[#0f0f0f] px-2.5 py-1 text-[11px] text-[#A89C91]">Total: {{ $categories->count() }}</span>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse($categories as $category)
                        <div class="rounded-lg border border-[#281F28] bg-[#0f0f0f] p-2">
                            <div class="mb-1 flex items-center justify-between">
                                <p class="text-[11px] uppercase tracking-[0.12em] text-[#8B807B]">Slug: {{ $category->slug }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.event-categories.update', $category) }}" class="flex min-w-[240px] flex-1 gap-2" x-data="{ submitting: false }" @submit="submitting = true">
                                @csrf
                                @method('PUT')
                                <input name="name" value="{{ $category->name }}" class="h-8 flex-1 rounded border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#EDE7E2]" minlength="2" maxlength="120" required>
                                <button class="inline-flex min-w-[72px] items-center justify-center rounded border border-[#312531] px-2 text-[11px] text-[#C4B9B0]" :disabled="submitting" :class="submitting ? 'opacity-60 cursor-not-allowed' : ''" x-text="submitting ? 'Saving...' : 'Save'"></button>
                            </form>
                            <form method="POST" action="{{ route('admin.event-categories.destroy', $category) }}" onsubmit="return confirm('Delete this ticket category? This cannot be undone.')" x-data="{ deleting: false }" @submit="deleting = true">
                                @csrf
                                @method('DELETE')
                                <button class="inline-flex min-w-[72px] items-center justify-center rounded border border-[#B22222]/50 px-2 py-1 text-[11px] text-[#F2B9B9]" :disabled="deleting" :class="deleting ? 'opacity-60 cursor-not-allowed' : ''" x-text="deleting ? 'Deleting...' : 'Delete'"></button>
                            </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#A89C91]">No categories yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'cancelled' => 'Cancelled'] as $key => $label)
                <a href="{{ route('admin.events.index', ['status' => $key]) }}" class="rounded-full border px-3 py-1 text-xs {{ ($status ?? 'all') === $key ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91]' }}">{{ $label }}</a>
            @endforeach
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                        <th class="px-3 py-2">Event</th>
                        <th class="px-3 py-2">Category</th>
                        <th class="px-3 py-2">Vendor</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Tickets</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                            <td class="px-3 py-2">{{ $event->title }}</td>
                            <td class="px-3 py-2 text-xs text-[#A19690]">{{ optional($event->category)->name ?: 'Uncategorized' }}</td>
                            <td class="px-3 py-2 text-xs">{{ $event->vendor->vendor_store_name ?: $event->vendor->name }}</td>
                            <td class="px-3 py-2 text-xs">{{ optional($event->start_at)->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2 uppercase">{{ $event->status }}</td>
                            <td class="px-3 py-2 text-xs">{{ (int) $event->ticket_types_count }} types / {{ (int) $event->tickets_sold_count }} issued</td>
                            <td class="px-3 py-2 text-xs">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.events.attendees', $event) }}" class="text-[#CFC1B4] hover:text-[#DED4CB]">Attendees</a>
                                    @if($event->status !== 'approved')
                                        <form method="POST" action="{{ route('admin.events.approve', $event) }}">
                                            @csrf
                                            <button class="text-[#86efac] hover:text-[#bbf7d0]" type="submit">Approve</button>
                                        </form>
                                    @endif
                                    @if($event->status !== 'cancelled')
                                        <form method="POST" action="{{ route('admin.events.cancel', $event) }}">
                                            @csrf
                                            <button class="text-[#fca5a5] hover:text-[#fecaca]" type="submit">Cancel</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-[#A89C91]">No events found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $events->links() }}</div>
    </div>
</section>
@endsection
