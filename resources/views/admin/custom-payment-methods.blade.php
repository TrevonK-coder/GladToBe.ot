@extends('layouts.app')

@section('title', 'GTB Admin | Custom Payment Methods')

@section('content')
<section class="mx-auto w-[95%] max-w-3xl py-10 space-y-6">
    @include('admin.partials.nav', [
        'title' => 'Custom Payment Methods',
        'subtitle' => 'Manage global payment methods available across all orders.',
        'active' => 'payment-methods',
    ])

    {{-- Flash messages --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-700/40 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">{{ session('error') }}</div>
    @endif

    {{-- Add new method --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#E2D9D2] mb-3">Add Payment Method</h3>
        <form action="{{ route('admin.custom-payment-methods.store') }}" method="POST" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-[200px]">
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Method Name</label>
                <input name="method_name" placeholder="e.g. Bank Transfer, PayPal, Cash" required
                    class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
            </div>
            <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Add Method</button>
        </form>
    </div>

    {{-- Methods list --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#E2D9D2] mb-3">Active Payment Methods</h3>
        <div class="space-y-2">
            @foreach($methods as $index => $method)
                <div class="flex items-center justify-between rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-[#D5CBC2]">{{ $method['name'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] uppercase tracking-wider
                            {{ $method['is_system'] ?? false ? 'border border-[#312531] text-[#8B807B]' : 'border border-emerald-700/30 text-emerald-400' }}">
                            {{ $method['is_system'] ?? false ? 'System' : 'Custom' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        @if(!($method['is_system'] ?? false))
                            {{-- Edit inline --}}
                            <details class="group">
                                <summary class="cursor-pointer text-xs text-[#F094C1] hover:underline">Edit</summary>
                                <form action="{{ route('admin.custom-payment-methods.update', $index) }}" method="POST"
                                    class="mt-2 flex items-center gap-2 rounded-lg border border-[#281F28] bg-[#0f0f0f] p-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="method_name" value="{{ $method['name'] }}" required
                                        class="h-8 rounded-md border border-[#312531] bg-[#111111] px-2 text-xs text-[#EDE7E2]">
                                    <button class="rounded-md border border-[#E74F98]/40 bg-[#161116] px-3 py-1 text-xs text-[#CEC0B3]">Save</button>
                                </form>
                            </details>
                            <form action="{{ route('admin.custom-payment-methods.delete', $index) }}" method="POST"
                                onsubmit="return confirm('Delete this payment method?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-400/70 hover:text-red-300 hover:underline">Delete</button>
                            </form>
                        @else
                            <span class="text-[10px] text-[#8B807B]">Cannot edit</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
