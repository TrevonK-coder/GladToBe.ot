@extends('layouts.app')

@section('title', 'GTB Customer | Orders')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('customer.account') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Account</a>
    </div>

    @include('customer.partials.orders-tabs', ['activeTab' => 'orders'])

    <div class="space-y-3">
        @forelse ($orders as $order)
            <article class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-[#E2D9D2]">{{ $order->order_number }}</p>
                        <p class="mt-1 text-xs text-[#A89C91]">{{ optional($order->placed_at)->format('d M Y, H:i') }} • {{ optional($order->product)->name ?: 'Product' }}</p>
                    </div>
                    <span class="rounded-full border border-[#312531] bg-[#151515] px-2.5 py-1 text-[11px] uppercase tracking-[0.08em] text-[#C2B4A8]">{{ $order->status }}</span>
                </div>
                <div class="mt-3 grid gap-2 text-sm text-[#CAC0B7] md:grid-cols-3">
                    <p>Quantity: <span class="text-[#E3DAD2]">{{ number_format($order->quantity) }}</span></p>
                    <p>Unit Price: <span class="text-[#E3DAD2]">Ksh {{ number_format($order->unit_price) }}</span></p>
                    <p>Total: <span class="text-[#E3DAD2]">Ksh {{ number_format($order->total_amount) }}</span></p>
                    @if($order->payment_method === 'mpesa')
                        <p class="md:col-span-3">M-Pesa Receipt: <span class="text-[#E3DAD2]">{{ data_get($order->payment_meta, 'mpesa_receipt_number') ?: data_get($order->payment_meta, 'receipt_number') ?: 'Pending' }}</span></p>
                    @endif
                    @if(!empty($order->selected_variations))
                        <p class="md:col-span-3">Selected Variations:
                            <span class="text-[#E3DAD2]">
                                {{ collect($order->selected_variations)->map(fn($value, $key) => $key . ': ' . $value)->implode(' • ') }}
                            </span>
                        </p>
                    @endif
                </div>
                <div class="mt-3">
                    <a href="{{ route('customer.orders.show', ['order' => $order->id]) }}" class="inline-flex rounded-lg border border-[#312531] bg-[#111111] px-3 py-1.5 text-xs text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">View Details</a>
                    @if($order->payment_method === 'custom' && $order->payment_status === 'instructions_pending' && \App\Support\PlatformSettings::get('manual_mpesa_number', '') !== '')
                        <a href="{{ route('checkout.pay', ['order' => $order->order_number]) }}" class="ml-2 inline-flex rounded-lg bg-[#EA61A3] px-3 py-1.5 text-xs font-bold text-[#0B0A0C] transition hover:bg-[#E74F98]">Pay with M-Pesa</a>
                    @elseif($order->payment_status === 'code_submitted')
                        <span class="ml-2 text-xs text-[#A89C91]">M-Pesa code sent, waiting for confirmation</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-8 text-center text-sm text-[#A89C91]">
                You do not have any orders yet.
            </div>
        @endforelse
    </div>
</section>
@endsection
