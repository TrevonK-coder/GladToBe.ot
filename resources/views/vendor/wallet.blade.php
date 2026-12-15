@extends('layouts.app')

@section('title', 'GTB Vendor | Wallet')

@section('content')
<section class="mx-auto w-[95%] max-w-6xl py-10">
    @include('vendor.partials.nav')

    <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Completed Sales</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($totalEarnings) }}</p>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">On Hold ({{ $holdDays }} days)</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($onHoldAmount) }}</p>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Pending / Reserved</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($totalReserved) }}</p>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Available Balance</p>
            <p class="mt-2 text-2xl font-bold text-[#D4C7BB]">Ksh {{ number_format($availableBalance) }}</p>
            <p class="mt-1 text-xs text-[#8B807B]">Available = completed orders older than {{ $holdDays }} days minus reserved withdrawals.</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Payout Settings</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Choose how you want to receive your withdrawals.</p>

            <form action="{{ route('vendor.wallet.payout.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Payout Method</label>
                    <select name="vendor_payout_method" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        <option value="">Select method</option>
                        <option value="custom" @selected(old('vendor_payout_method', $vendor->vendor_payout_method) === 'custom')>Custom</option>
                        <option value="mpesa" @selected(old('vendor_payout_method', $vendor->vendor_payout_method) === 'mpesa')>M-Pesa</option>
                        <option value="bank" @selected(old('vendor_payout_method', $vendor->vendor_payout_method) === 'bank')>Bank</option>
                        <option value="paypal" @selected(old('vendor_payout_method', $vendor->vendor_payout_method) === 'paypal')>PayPal</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Phone / Account</label>
                    <input name="vendor_payout_phone" required value="{{ old('vendor_payout_phone', $vendor->vendor_payout_phone) }}" placeholder="2547XXXXXXXX or account number" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>

                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save Payout Setup</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Request Withdrawal</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Submit a withdrawal from your available wallet balance.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('vendor.wallet.withdrawals.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Amount (Ksh)</label>
                    <input type="number" name="amount" required min="1" max="{{ $availableBalance }}" value="{{ old('amount') }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">Available: Ksh {{ number_format($availableBalance) }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Note (Optional)</label>
                    <textarea name="note" rows="3" placeholder="Optional note for admin" class="w-full rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#EDE7E2]">{{ old('note') }}</textarea>
                </div>

                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm" @disabled($availableBalance < 1)>Submit Withdrawal Request</button>
            </form>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Withdrawal Requests</h2>
            <a href="{{ route('vendor.wallet.withdrawals.export') }}" class="rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-xs text-[#C4B9B0]">Export CSV</a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Amount</th>
                        <th class="px-3 py-2">Method</th>
                        <th class="px-3 py-2">Phone / Account</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($withdrawalRequests as $requestItem)
                        <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                            <td class="px-3 py-2">{{ $requestItem->created_at?->format('d M Y') }}</td>
                            <td class="px-3 py-2">Ksh {{ number_format($requestItem->amount) }}</td>
                            <td class="px-3 py-2 uppercase">{{ $requestItem->payout_method }}</td>
                            <td class="px-3 py-2">{{ $requestItem->payout_phone }}</td>
                            <td class="px-3 py-2">
                                <span class="rounded-full border border-[#312531] bg-[#120E12] px-2 py-0.5 text-[11px] uppercase text-[#C4B9B0]">{{ $requestItem->status }}</span>
                            </td>
                            <td class="px-3 py-2 text-xs text-[#B4A89E]">
                                @if ($requestItem->payout_reference)
                                    <p>Ref: <span class="text-[#D1C3B6]">{{ $requestItem->payout_reference }}</span></p>
                                @endif
                                @if ($requestItem->rejection_reason)
                                    <p>Reason: <span class="text-[#D1C3B6]">{{ $requestItem->rejection_reason }}</span></p>
                                @endif
                                @if ($requestItem->status_timeline)
                                    <p class="mt-1 text-[#8B807B]">Timeline:</p>
                                    <ul class="mt-1 space-y-0.5 text-[#8B807B]">
                                        @foreach ($requestItem->status_timeline as $event)
                                            <li>• {{ ucfirst($event['status'] ?? 'updated') }} · {{ isset($event['at']) ? \Carbon\Carbon::parse($event['at'])->format('d M Y H:i') : '-' }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <a href="{{ route('vendor.support', ['source' => 'withdrawal', 'entity_id' => $requestItem->id]) }}" class="mt-1 inline-flex text-[11px] text-[#E74F98]">Report issue</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-5 text-center text-[#A89C91]">No withdrawal requests yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@include('vendor.partials.bottom-nav')
