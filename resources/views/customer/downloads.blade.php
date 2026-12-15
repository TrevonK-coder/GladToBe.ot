@extends('layouts.app')

@section('title', 'GTB Customer | Downloads')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">My Downloads</h1>
            <p class="mt-1 text-sm text-[#A89C91]">Access digital products from paid orders.</p>
        </div>
        <a href="{{ route('customer.account') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Back to Account</a>
    </div>

    @include('customer.partials.orders-tabs', ['activeTab' => 'downloads'])

    @if ($errors->has('checkout'))
        <div class="mb-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-3 py-2 text-xs text-[#F2B9B9]">{{ $errors->first('checkout') }}</div>
    @endif

    <div class="space-y-3">
        @forelse ($downloads as $order)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-[#E2D9D2]">{{ $order->order_number }}</p>
                        <p class="text-xs text-[#A89C91]">{{ optional($order->product)->name ?: 'Digital Product' }} · Vendor: {{ optional($order->user)->vendor_store_name ?: optional($order->user)->name ?: 'N/A' }}</p>
                        <p class="mt-1 text-xs text-[#8B807B]">M-Pesa Receipt: {{ data_get($order->payment_meta, 'mpesa_receipt_number') ?: data_get($order->payment_meta, 'receipt_number') ?: 'N/A' }}</p>
                    </div>
                    <div class="text-right text-xs text-[#A89C91]">
                        <p>Downloads: {{ (int) $order->digital_download_count }} / {{ $order->digital_download_max ?: '∞' }}</p>
                        <p>Expires: {{ $order->digital_download_expires_at ? $order->digital_download_expires_at->format('d M Y H:i') : 'No expiry' }}</p>
                    </div>
                </div>

                <div class="mt-3">
                    <a href="{{ route('customer.downloads.download', ['order' => $order->id, 'token' => $order->digital_download_token]) }}" class="inline-flex rounded-lg border border-[#312531] bg-[#111111] px-3 py-1.5 text-xs text-[#CFC1B4] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">Download File</a>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-8 text-center text-sm text-[#A89C91]">
                No digital downloads available yet.
            </div>
        @endforelse
    </div>
</section>
@endsection
