@extends('layouts.app')

@section('title', 'GTB Vendor | Activity')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#F4E8C0]">Activity Trail</h2>
        <p class="mt-1 text-sm text-[#BCA97D]">Track who changed what on orders, payouts, and profile actions.</p>

        <div class="mt-4 space-y-3">
            @forelse ($activities as $activity)
                <div class="rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-[#F3E8C2]">{{ $activity->description }}</p>
                        <span class="text-xs text-[#9f8f67]">{{ optional($activity->created_at)->format('d M Y H:i') }}</span>
                    </div>
                    <p class="mt-1 text-xs uppercase tracking-[0.16em] text-[#B8A679]">{{ $activity->action }}</p>
                </div>
            @empty
                <p class="text-sm text-[#BCA97D]">No activity entries yet.</p>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $activities->links() }}
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
