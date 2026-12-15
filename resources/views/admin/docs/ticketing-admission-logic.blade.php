@extends('layouts.app')

@section('title', 'GTB | Ticketing Admission Logic')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @if(auth()->user()?->role === 'superadmin')
        @include('superadmin.partials.nav', [
            'title' => 'Ticketing Admission Logic',
            'subtitle' => 'Operational reference for ticket issuance, activation, and event gate check-in.',
            'active' => 'ticketing-logic',
        ])
    @else
        @include('admin.partials.nav', [
            'title' => 'Ticketing Admission Logic',
            'subtitle' => 'Operational reference for ticket issuance, activation, and event gate check-in.',
            'active' => 'ticketing-logic',
        ])
    @endif

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-[#E2D9D2]">Event Ticketing Admission Playbook</h2>
                <p class="mt-1 text-xs text-[#A89C91]">Source: <code class="rounded bg-[#111111] px-1.5 py-0.5 text-[#C2B4A8]">EVENT_TICKETING_ADMISSION_LOGIC.md</code></p>
            </div>
            @if(!empty($docUpdatedAt))
                <span class="rounded-full border border-[#312531] bg-[#111111] px-3 py-1 text-[11px] text-[#A89C91]">Updated: {{ $docUpdatedAt }}</span>
            @endif
        </div>

        <article class="prose prose-invert max-w-none prose-headings:text-[#E2D9D2] prose-p:text-[#C2B4A8] prose-strong:text-[#E3DAD2] prose-code:text-[#D7CBC1] prose-pre:bg-[#111111] prose-pre:text-[#D5C9BF] prose-li:text-[#B5A99E]">
            {!! $docHtml !!}
        </article>
    </div>
</section>
@endsection
