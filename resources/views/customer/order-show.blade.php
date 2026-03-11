@extends('layouts.app')

@section('title', 'GTB Customer | Order Details')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">Order {{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-[#BCA97D]">Placed {{ optional($order->placed_at)->format('d M Y, H:i') ?: 'N/A' }}</p>
        </div>
        <a href="{{ route('customer.orders.index') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Orders</a>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Status Timeline</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($timeline as $step)
                        <div class="flex items-center gap-3 rounded-lg border px-3 py-2 {{ $step['state'] === 'complete' ? 'border-[#2a4730] bg-[#102015]' : ($step['state'] === 'current' ? 'border-[#D4AF37]/45 bg-[#1b160c]' : 'border-[#2f2618] bg-[#111111]') }}">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold {{ $step['state'] === 'complete' ? 'bg-[#2d8a41] text-white' : ($step['state'] === 'current' ? 'bg-[#D4AF37] text-[#1b1203]' : 'bg-[#2a2418] text-[#BCA97D]') }}">
                                @if ($step['state'] === 'complete')
                                    ✓
                                @elseif ($step['state'] === 'current')
                                    •
                                @else
                                    ○
                                @endif
                            </span>
                            <p class="text-sm font-medium {{ $step['state'] === 'pending' ? 'text-[#BCA97D]' : 'text-[#F4E8C0]' }}">{{ $step['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            @if($shipment)
                <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
                    <h2 class="text-lg font-semibold text-[#F4E8C0]">Shipping Timeline</h2>
                    <p class="mt-1 text-xs text-[#BCA97D]">You will keep receiving updates as shipment status changes until delivery is completed.</p>

                    <div class="mt-3 grid gap-2 text-sm text-[#DCCDA5] md:grid-cols-2">
                        <p>Tracking Number: <span class="text-[#F6E9BF]">{{ $shipment->tracking_number ?: 'Pending' }}</span></p>
                        <p>Courier: <span class="text-[#F6E9BF]">{{ $shipment->courier_name ?: 'Pending assignment' }}</span></p>
                        <p>Pickup Point: <span class="text-[#F6E9BF]">{{ $shipment->pickup_name ?: 'Not set' }}</span></p>
                        <p>Pickup City: <span class="text-[#F6E9BF]">{{ $shipment->pickup_city ?: 'Not set' }}</span></p>
                        <p>Current Location: <span class="text-[#F6E9BF]">{{ $shipment->current_location ?: 'Will be shared once available' }}</span></p>
                        <p>Estimated Delivery: <span class="text-[#F6E9BF]">{{ optional($shipment->estimated_delivery_at)->format('d M Y, H:i') ?: 'Not set yet' }}</span></p>
                    </div>

                    @php
                        $pickupLat = $shipment->pickup_latitude ?? optional($shipment->pickupLocation)->latitude;
                        $pickupLng = $shipment->pickup_longitude ?? optional($shipment->pickupLocation)->longitude;
                    @endphp
                    @if(!is_null($pickupLat) && !is_null($pickupLng))
                        <div class="mt-3">
                            <a
                                href="https://www.google.com/maps/dir/?api=1&destination={{ $pickupLat }},{{ $pickupLng }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]"
                            >Get Pickup Directions</a>
                        </div>
                    @endif

                    <div class="mt-4 space-y-3">
                        @foreach ($shipmentTimeline as $step)
                            <div class="flex items-center gap-3 rounded-lg border px-3 py-2 {{ $step['state'] === 'complete' ? 'border-[#2a4730] bg-[#102015]' : ($step['state'] === 'current' ? 'border-[#D4AF37]/45 bg-[#1b160c]' : 'border-[#2f2618] bg-[#111111]') }}">
                                <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold {{ $step['state'] === 'complete' ? 'bg-[#2d8a41] text-white' : ($step['state'] === 'current' ? 'bg-[#D4AF37] text-[#1b1203]' : 'bg-[#2a2418] text-[#BCA97D]') }}">
                                    @if ($step['state'] === 'complete')
                                        ✓
                                    @elseif ($step['state'] === 'current')
                                        •
                                    @else
                                        ○
                                    @endif
                                </span>
                                <p class="text-sm font-medium {{ $step['state'] === 'pending' ? 'text-[#BCA97D]' : 'text-[#F4E8C0]' }}">{{ $step['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Order Summary</h2>
                <div class="mt-3 grid gap-2 text-sm text-[#DCCDA5] md:grid-cols-2">
                    <p>Product: <span class="text-[#F6E9BF]">{{ optional($order->product)->name ?: 'Product' }}</span></p>
                    <p>Status: <span class="text-[#F6E9BF] uppercase">{{ $order->status }}</span></p>
                    @if(!empty($order->selected_variations))
                        <p class="md:col-span-2">Selected Variations:
                            <span class="text-[#F6E9BF]">
                                {{ collect($order->selected_variations)->map(fn($value, $key) => $key . ': ' . $value)->implode(' • ') }}
                            </span>
                        </p>
                    @endif
                    <p>Quantity: <span class="text-[#F6E9BF]">{{ number_format($order->quantity) }}</span></p>
                    <p>Unit Price: <span class="text-[#F6E9BF]">Ksh {{ number_format($order->unit_price) }}</span></p>
                    <p class="md:col-span-2">Total: <span class="text-[#F6E9BF]">Ksh {{ number_format($order->total_amount) }}</span></p>
                    @if($order->payment_method === 'mpesa')
                        <p class="md:col-span-2">M-Pesa Receipt: <span class="text-[#F6E9BF]">{{ data_get($order->payment_meta, 'mpesa_receipt_number') ?: data_get($order->payment_meta, 'receipt_number') ?: 'Pending' }}</span></p>
                    @endif
                </div>
                @if ($order->notes)
                    <div class="mt-3 rounded-lg border border-[#2f2618] bg-[#111111] p-3 text-xs text-[#BCA97D]">
                        {{ $order->notes }}
                    </div>
                @endif

                @if($order->digital_download_token)
                    <div class="mt-3">
                        <a href="{{ route('customer.downloads.download', ['order' => $order->id, 'token' => $order->digital_download_token]) }}" class="inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Download Digital Product</a>
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Order Requests</h2>
                <p class="mt-1 text-xs text-[#BCA97D]">Use these actions to submit cancellation, return, or refund requests based on order eligibility rules.</p>

                @if ($errors->has('request_action'))
                    <div class="mt-3 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-3 py-2 text-xs text-[#F2B9B9]">
                        {{ $errors->first('request_action') }}
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    <form action="{{ route('customer.orders.request.cancel', ['order' => $order->id]) }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs transition {{ $cancelEligible ? 'border-[#3a2f1c] bg-[#111111] text-[#E8D39B] hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]' : 'cursor-not-allowed border-[#2b2b2b] bg-[#131313] text-[#6f6650]' }}" @disabled(! $cancelEligible)>Request Cancellation</button>
                    </form>

                    <form action="{{ route('customer.orders.request.return', ['order' => $order->id]) }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs transition {{ $returnEligible ? 'border-[#3a2f1c] bg-[#111111] text-[#E8D39B] hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]' : 'cursor-not-allowed border-[#2b2b2b] bg-[#131313] text-[#6f6650]' }}" @disabled(! $returnEligible)>Request Return</button>
                    </form>

                    <form action="{{ route('customer.orders.request.refund', ['order' => $order->id]) }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs transition {{ $refundEligible ? 'border-[#3a2f1c] bg-[#111111] text-[#E8D39B] hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]' : 'cursor-not-allowed border-[#2b2b2b] bg-[#131313] text-[#6f6650]' }}" @disabled(! $refundEligible)>Request Refund</button>
                    </form>
                </div>

                <div class="mt-3 space-y-1 text-[11px] text-[#9f8f67]">
                    <p>Cancellation: only for pending/paid/processing orders within 24 hours.</p>
                    <p>Return: only for shipped/completed orders within 7 days.</p>
                    <p>Refund: only for completed orders within 7 days.</p>
                </div>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Vendor / Store</h2>
                <div class="mt-3 text-sm text-[#DCCDA5]">
                    <p class="font-semibold text-[#F6E9BF]">{{ optional($order->user)->vendor_store_name ?: optional($order->user)->name ?: 'Vendor' }}</p>
                    @if ($order->user)
                        <p class="mt-1 text-xs text-[#BCA97D]">{{ $order->user->email }}</p>
                        <a href="{{ route('vendors.show', ['slug' => $order->user->vendorProfileSlug()]) }}" class="mt-3 inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">View Store</a>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
                <h2 class="text-lg font-semibold text-[#F4E8C0]">Need Help?</h2>
                <p class="mt-2 text-xs leading-5 text-[#BCA97D]">If your order has an issue, contact support from your vendor panel communication channel or reach platform support for assistance.</p>
                <a href="{{ route('customer.support.create', ['order' => $order->id]) }}" class="mt-3 inline-flex rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] transition hover:border-[#D4AF37]/45 hover:text-[#F3E2B6]">Report issue with this order</a>
            </div>
        </aside>
    </div>
</section>
@endsection
