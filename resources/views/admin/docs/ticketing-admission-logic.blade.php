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

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Event Ticketing Admission Playbook</h2>
                <p class="mt-1 text-xs text-[#BCA97D]">Source: <code class="rounded bg-[#111111] px-1.5 py-0.5 text-[#D9C691]">EVENT_TICKETING_ADMISSION_LOGIC.md</code></p>
            </div>
            @if(!empty($docUpdatedAt))
                <span class="rounded-full border border-[#3a2f1c] bg-[#111111] px-3 py-1 text-[11px] text-[#BCA97D]">Updated: {{ $docUpdatedAt }}</span>
            @endif
        </div>

        <article class="prose prose-invert max-w-none prose-headings:text-[#F4E8C0] prose-p:text-[#D9C691] prose-strong:text-[#F6E9BF] prose-code:text-[#F0DDA8] prose-pre:bg-[#111111] prose-pre:text-[#E9D7AB] prose-li:text-[#C9B68A]">
            {!! $docHtml !!}
        </article>
    </div>
</section>
@endsection
