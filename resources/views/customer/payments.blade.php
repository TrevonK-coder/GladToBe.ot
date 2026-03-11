@extends('layouts.app')

@section('title', 'GTB Customer | Payments')

@section('content')
<section
    class="mx-auto w-[95%] max-w-6xl py-10"
    x-data="{
        statuses: @js($payments->mapWithKeys(fn($order) => [
            (string) $order->id => [
                'status' => (string) $order->status,
                'payment_status' => (string) ($order->payment_status ?? 'pending'),
                'payment_reference' => (string) ($order->payment_reference ?? ''),
            ],
        ])),
        poller: null,
        startPolling() {
            this.refreshStatuses();
            this.poller = setInterval(() => this.refreshStatuses(), 8000);
        },
        async refreshStatuses() {
            try {
                const response = await fetch(@js(route('customer.payments.feed')), {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                const incoming = Array.isArray(payload.items) ? payload.items : [];

                incoming.forEach((item) => {
                    this.statuses[String(item.id)] = {
                        status: String(item.status || 'pending'),
                        payment_status: String(item.payment_status || 'pending'),
                        payment_reference: String(item.payment_reference || ''),
                    };
                });
            } catch (error) {
            }
        },
        orderStatus(orderId, fallback) {
            return this.statuses[String(orderId)]?.status || fallback;
        },
        paymentStatus(orderId, fallback) {
            return this.statuses[String(orderId)]?.payment_status || fallback;
        },
        paymentReference(orderId, fallback) {
            const value = this.statuses[String(orderId)]?.payment_reference;
            return value ? value : fallback;
        },
        needsCheck(orderId) {
            return this.paymentStatus(orderId, 'pending') !== 'paid';
        },
    }"
    x-init="startPolling()"
>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('customer.orders.index') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Orders</a>
    </div>

    <div class="space-y-3">
        @forelse ($payments as $order)
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-[#F4E8C0]">{{ $order->order_number }}</p>
                        <p class="text-xs text-[#BCA97D]">{{ optional($order->placed_at)->format('d M Y, H:i') }} · {{ optional($order->product)->name ?: 'Product' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-[#F6E9BF]">Ksh {{ number_format($order->total_amount) }}</p>
                        <span class="text-[11px] uppercase text-[#D8C79C]" x-text="orderStatus('{{ $order->id }}', '{{ $order->status }}')"></span>
                        @if($order->payment_method)
                            <p class="mt-1 text-[11px] uppercase text-[#9f8f67]">
                                {{ $order->payment_method }} · <span x-text="paymentStatus('{{ $order->id }}', '{{ $order->payment_status ?: 'pending' }}')"></span>
                            </p>
                        @endif
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('customer.orders.receipt', ['order' => $order->id]) }}" class="inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Download Receipt</a>
                    @if($order->payment_method === 'mpesa')
                        <span class="ml-2 inline-flex rounded-lg border border-[#2f2618] bg-[#111111] px-3 py-1.5 text-[11px] text-[#BCA97D]" x-text="'Ref: ' + paymentReference('{{ $order->id }}', '{{ $order->payment_reference ?: 'N/A' }}')"></span>
                        <form action="{{ route('customer.payments.check', ['order' => $order->id]) }}" method="POST" class="inline-block ml-2" x-show="needsCheck('{{ $order->id }}')" x-cloak>
                            @csrf
                            <button class="inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Check Payment Status</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-8 text-center text-sm text-[#BCA97D]">No payment records available yet.</div>
        @endforelse
    </div>
</section>
@endsection
