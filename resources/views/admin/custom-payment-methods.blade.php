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
    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#F4E8C0] mb-3">Add Payment Method</h3>
        <form action="{{ route('admin.custom-payment-methods.store') }}" method="POST" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-[200px]">
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Method Name</label>
                <input name="method_name" placeholder="e.g. Bank Transfer, PayPal, Cash" required
                    class="h-10 w-full rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#F7EFD8]">
            </div>
            <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Add Method</button>
        </form>
    </div>

    {{-- Methods list --}}
    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#F4E8C0] mb-3">Active Payment Methods</h3>
        <div class="space-y-2">
            @foreach($methods as $index => $method)
                <div class="flex items-center justify-between rounded-lg border border-[#2f2618] bg-[#111111] p-3">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-[#E7D8B0]">{{ $method['name'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] uppercase tracking-wider
                            {{ $method['is_system'] ?? false ? 'border border-[#3a2f1c] text-[#9f8f67]' : 'border border-emerald-700/30 text-emerald-400' }}">
                            {{ $method['is_system'] ?? false ? 'System' : 'Custom' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        @if(!($method['is_system'] ?? false))
                            {{-- Edit inline --}}
                            <details class="group">
                                <summary class="cursor-pointer text-xs text-[#E5C56A] hover:underline">Edit</summary>
                                <form action="{{ route('admin.custom-payment-methods.update', $index) }}" method="POST"
                                    class="mt-2 flex items-center gap-2 rounded-lg border border-[#2f2618] bg-[#0f0f0f] p-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="method_name" value="{{ $method['name'] }}" required
                                        class="h-8 rounded-md border border-[#3a2f1c] bg-[#111111] px-2 text-xs text-[#F7EFD8]">
                                    <button class="rounded-md border border-[#D4AF37]/40 bg-[#1a150d] px-3 py-1 text-xs text-[#EFD792]">Save</button>
                                </form>
                            </details>
                            <form action="{{ route('admin.custom-payment-methods.delete', $index) }}" method="POST"
                                onsubmit="return confirm('Delete this payment method?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-400/70 hover:text-red-300 hover:underline">Delete</button>
                            </form>
                        @else
                            <span class="text-[10px] text-[#9f8f67]">Cannot edit</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
