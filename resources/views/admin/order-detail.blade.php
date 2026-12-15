@extends('layouts.app')

@section('title', 'GTB Admin | Order Detail')

@section('content')
<section class="mx-auto w-[95%] max-w-4xl py-10 space-y-6">
    @include('admin.partials.nav', [
        'title' => 'Order Detail',
        'subtitle' => 'View order information, manage payments, and delivery.',
        'active' => 'orders',
    ])

    {{-- Flash messages --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-700/40 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">{{ session('error') }}</div>
    @endif

    {{-- ── Order Summary ──────────────────────────────────────────── --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-[#E2D9D2]">Order #{{ $order->order_number }}</h2>
                <p class="mt-1 text-sm text-[#A89C91]">
                    Customer: {{ $order->customer_name }}
                    @if($order->customer_email) · {{ $order->customer_email }} @endif
                </p>
                <p class="text-sm text-[#A89C91]">
                    Vendor: {{ optional($order->user)->vendor_store_name ?: optional($order->user)->name ?: 'N/A' }}
                </p>
                <p class="text-sm text-[#A89C91]">
                    Product: {{ optional($order->product)->name ?: 'Product deleted' }}
                    <span class="ml-2 inline-block rounded-full border border-[#312531] bg-[#111111] px-2 py-0.5 text-[10px] uppercase tracking-wider text-[#BAAFA5]">{{ $productType }}</span>
                </p>
                <p class="text-sm text-[#A89C91]">Quantity: {{ $order->quantity }}</p>
                @if($order->placed_at)
                    <p class="text-xs text-[#8B807B]">Placed: {{ $order->placed_at->format('d M Y, H:i') }}</p>
                @endif
            </div>
            <div class="text-right">
                <p class="text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format((int) $order->total_amount) }}</p>
                <p class="mt-1 text-sm uppercase text-[#C4B9B0]">Status: <span class="font-semibold">{{ $order->status }}</span></p>
            </div>
        </div>

        {{-- Payment progress --}}
        @php
            $progressPercent = $order->total_amount > 0 ? min(100, round(($totalPaid / $order->total_amount) * 100)) : 0;
        @endphp
        <div>
            <div class="flex items-center justify-between text-xs text-[#A89C91] mb-1">
                <span>Paid: Ksh {{ number_format($totalPaid) }}</span>
                <span>Remaining: Ksh {{ number_format($remainingBalance) }}</span>
            </div>
            <div class="h-2 w-full rounded-full bg-[#161116] overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 {{ $progressPercent >= 100 ? 'bg-emerald-500' : 'bg-[#E74F98]' }}" style="width: {{ $progressPercent }}%"></div>
            </div>
            <p class="mt-1 text-[11px] text-[#8B807B]">{{ $progressPercent }}% paid</p>
        </div>
    </div>

    {{-- ── Order Status Management ────────────────────────────────── --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#E2D9D2] mb-3">Update Order Status</h3>
        <form action="{{ route('admin.orders.status.update', $order) }}" method="POST" class="flex flex-wrap items-center gap-3">
            @csrf
            <select name="status" class="h-10 rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                @foreach (['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'] as $statusOption)
                    <option value="{{ $statusOption }}" @selected($order->status === $statusOption)>{{ strtoupper($statusOption) }}</option>
                @endforeach
            </select>
            <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Update Status</button>
        </form>
        @if($productType === 'physical')
            <p class="mt-2 text-xs text-[#8B807B]">Physical products: paid → processing → shipped → completed</p>
        @else
            <p class="mt-2 text-xs text-[#8B807B]">{{ ucfirst($productType) }} products auto-complete when fully paid.</p>
        @endif
    </div>

    {{-- ── Record Payment ─────────────────────────────────────────── --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#E2D9D2]">Record Payment</h3>
        <p class="text-xs text-[#8B807B] mt-1 mb-4">Add a payment record for this order. M-Pesa payments will be verified via STK query.</p>

        <form action="{{ route('admin.orders.payments.store', $order) }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Payment Method *</label>
                    <select name="payment_method" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        @foreach($paymentMethods as $method)
                            <option value="{{ $method['slug'] }}">{{ $method['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Amount (Ksh) *</label>
                    <input type="number" name="amount" value="{{ $remainingBalance }}" min="1" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Till Number</label>
                    <input name="till_number" placeholder="e.g. 174379" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Reference / Checkout Request ID</label>
                    <input name="payment_reference" placeholder="M-Pesa ref or till ref" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Payer Name</label>
                    <input name="payer_name" placeholder="Name of payer" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Payment Date</label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>
            <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Record Payment</button>
        </form>
    </div>

    {{-- ── Payment History ─────────────────────────────────────────── --}}
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h3 class="text-md font-semibold text-[#E2D9D2] mb-3">Payment History</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                        <th class="px-3 py-2">Method</th>
                        <th class="px-3 py-2">Till #</th>
                        <th class="px-3 py-2">Reference</th>
                        <th class="px-3 py-2">Name</th>
                        <th class="px-3 py-2">Amount</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Reason</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr class="border-t border-[#1B161B] text-[#D5CBC2]">
                            <td class="px-3 py-2">
                                <span class="inline-block rounded-full border border-[#312531] bg-[#111111] px-2 py-0.5 text-[10px] uppercase">{{ $payment->method }}</span>
                            </td>
                            <td class="px-3 py-2 text-xs">{{ $payment->till_number ?: '—' }}</td>
                            <td class="px-3 py-2 text-xs font-mono">{{ $payment->reference ?: '—' }}</td>
                            <td class="px-3 py-2 text-xs">{{ $payment->name ?: '—' }}</td>
                            <td class="px-3 py-2 text-xs font-semibold">Ksh {{ number_format((int) $payment->amount) }}</td>
                            <td class="px-3 py-2 text-xs text-[#A19690]">{{ $payment->date ? $payment->date->format('d M Y') : '—' }}</td>
                            <td class="px-3 py-2">
                                @php
                                    $statusColor = match($payment->status) {
                                        'success' => 'text-emerald-400',
                                        'failed' => 'text-red-400',
                                        default => 'text-amber-400',
                                    };
                                @endphp
                                <span class="text-xs font-semibold uppercase {{ $statusColor }}">{{ $payment->status }}</span>
                            </td>
                            <td class="px-3 py-2 text-xs text-[#A19690] max-w-[200px] truncate" title="{{ $payment->reason }}">{{ $payment->reason ?: '—' }}</td>
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-2">
                                    @if($payment->method === 'mpesa')
                                        <form action="{{ route('admin.orders.check-mpesa', [$order, $payment]) }}" method="POST" class="inline">
                                            @csrf
                                            <button class="text-xs text-[#F094C1] hover:underline" title="Query M-Pesa API for status">Check</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.orders.payments.delete', [$order, $payment]) }}" method="POST" class="inline" onsubmit="return confirm('Delete this payment record?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-xs text-red-400/70 hover:text-red-300 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-6 text-center text-[#A89C91]">No payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Delivery Status ─────────────────────────────────────────── --}}
    @if(in_array($productType, ['ticket', 'digital']))
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h3 class="text-md font-semibold text-[#E2D9D2] mb-3">Delivery Status</h3>

            @if($productType === 'ticket')
                @php
                    $tickets = $order->ticketInstances ?? collect();
                @endphp
                @if($tickets->count() > 0)
                    <div class="rounded-lg border border-emerald-700/30 bg-emerald-950/15 p-3 mb-3">
                        <p class="text-sm text-emerald-300">✓ {{ $tickets->count() }} ticket(s) issued</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs text-[#D5CBC2]">
                            <thead>
                                <tr class="text-left uppercase tracking-wider text-[#8B807B]">
                                    <th class="px-2 py-1">Code</th>
                                    <th class="px-2 py-1">Status</th>
                                    <th class="px-2 py-1">Check-in</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tickets as $ticket)
                                    <tr class="border-t border-[#1B161B]">
                                        <td class="px-2 py-1 font-mono">{{ $ticket->ticket_code }}</td>
                                        <td class="px-2 py-1 uppercase">{{ $ticket->status }}</td>
                                        <td class="px-2 py-1">{{ optional($ticket->checkin_time)->format('d M Y H:i') ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-[#A89C91]">No tickets issued yet. Tickets will be issued and emailed when payment is confirmed.</p>
                @endif
            @elseif($productType === 'digital')
                @if($order->digital_delivery_sent_at)
                    <div class="rounded-lg border border-emerald-700/30 bg-emerald-950/15 p-3">
                        <p class="text-sm text-emerald-300">✓ Download link sent at {{ $order->digital_delivery_sent_at->format('d M Y, H:i') }}</p>
                        <p class="text-xs text-[#8B807B] mt-1">Downloads: {{ $order->digital_download_count }}/{{ $order->digital_download_max ?: '∞' }}</p>
                    </div>
                @else
                    <p class="text-sm text-[#A89C91]">Download not yet delivered. Will be sent when payment is confirmed.</p>
                @endif
            @endif
        </div>
    @endif

    {{-- ── Shipment Status (physical) ──────────────────────────────── --}}
    @if($productType === 'physical' && $order->shipment)
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h3 class="text-md font-semibold text-[#E2D9D2] mb-3">Shipment</h3>
            <p class="text-sm text-[#A89C91]">Status: {{ $order->shipment->status }}</p>
            @if($order->shipment->tracking_number)
                <p class="text-sm text-[#A89C91]">Tracking: {{ $order->shipment->tracking_number }}</p>
            @endif
        </div>
    @endif

    <div class="text-center">
        <a href="{{ route('admin.orders.index') }}" class="inline-flex rounded-lg border border-[#312531] bg-[#111111] px-4 py-2 text-xs text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">← Back to Orders</a>
    </div>
</section>
@endsection