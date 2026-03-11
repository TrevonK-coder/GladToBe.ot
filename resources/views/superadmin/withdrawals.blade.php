@extends('layouts.app')

@section('title', 'GTB Superadmin | Withdrawals')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('superadmin.partials.nav', [
        'title' => 'Withdrawal Oversight',
        'subtitle' => 'Review and process vendor payout requests from one place.',
        'active' => 'withdrawals',
    ])

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#F4E8C0]">Withdrawal Requests</h2>
        <p class="mt-1 text-sm text-[#BCA97D]">Approve, reject, or mark processing. Vendors are notified automatically.</p>

        <div class="mt-3 flex flex-wrap gap-2">
            @php
                $statusTabs = [
                    'all' => 'All',
                    'pending' => 'Pending',
                    'processing' => 'Processing',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ];
            @endphp
            @foreach ($statusTabs as $statusKey => $statusLabel)
                <a
                    href="{{ route('superadmin.withdrawals.index', ['status' => $statusKey, 'range' => $currentRange ?? 'all']) }}"
                    class="rounded-full border px-3 py-1 text-xs transition {{ ($currentStatus ?? 'all') === $statusKey ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/40 hover:text-[#EED79A]' }}"
                >
                    {{ $statusLabel }}
                    <span class="ml-1 text-[11px] text-[#8f825f]">(
                        {{ $statusKey === 'all'
                            ? number_format((int) collect($statusCounts ?? [])->sum())
                            : number_format((int) (($statusCounts[$statusKey] ?? 0))) }}
                    )</span>
                </a>
            @endforeach
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            @php
                $rangeTabs = [
                    'all' => 'All Time',
                    'today' => 'Today',
                    '7d' => 'Last 7 Days',
                    '30d' => 'Last 30 Days',
                ];
            @endphp
            @foreach ($rangeTabs as $rangeKey => $rangeLabel)
                <a
                    href="{{ route('superadmin.withdrawals.index', ['status' => $currentStatus ?? 'all', 'range' => $rangeKey]) }}"
                    class="rounded-full border px-3 py-1 text-xs transition {{ ($currentRange ?? 'all') === $rangeKey ? 'border-[#D4AF37]/55 bg-[#2a2113] text-[#F3D990]' : 'border-[#3a2f1c] bg-[#111111] text-[#BCA97D] hover:border-[#D4AF37]/40 hover:text-[#EED79A]' }}"
                >
                    {{ $rangeLabel }}
                </a>
            @endforeach
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                        <th class="px-3 py-2">Vendor</th>
                        <th class="px-3 py-2">Amount</th>
                        <th class="px-3 py-2">Method</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Lifecycle</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($withdrawalRequests as $item)
                        <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                            <td class="px-3 py-2">
                                <p class="text-sm font-semibold">{{ optional($item->user)->vendor_store_name ?: optional($item->user)->name }}</p>
                                <p class="text-xs text-[#B8A679]">{{ optional($item->user)->email }}</p>
                            </td>
                            <td class="px-3 py-2">Ksh {{ number_format($item->amount) }}</td>
                            <td class="px-3 py-2 uppercase">{{ $item->payout_method }}</td>
                            <td class="px-3 py-2 uppercase">{{ $item->status }}</td>
                            <td class="px-3 py-2 text-xs text-[#B8A679]">
                                <p>Requested: {{ $item->created_at?->format('d M Y H:i') }}</p>
                                @if ($item->payout_reference)
                                    <p>Ref: {{ $item->payout_reference }}</p>
                                @endif
                                @if ($item->mpesa_conversation_id)
                                    <p>Conversation: {{ $item->mpesa_conversation_id }}</p>
                                @endif
                                @if ($item->mpesa_originator_conversation_id)
                                    <p>Originator: {{ $item->mpesa_originator_conversation_id }}</p>
                                @endif
                                @if ($item->payout_sent_at)
                                    <p>Sent: {{ $item->payout_sent_at->format('d M Y H:i') }}</p>
                                @endif
                                @if ($item->rejection_reason)
                                    <p>Reason: {{ $item->rejection_reason }}</p>
                                @endif
                                @if ($item->processed_at)
                                    <p>Processed: {{ $item->processed_at->format('d M Y H:i') }}</p>
                                @endif
                                @if (is_array($item->status_timeline) && count($item->status_timeline) > 0)
                                    <p>Timeline events: {{ count($item->status_timeline) }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <form action="{{ route('superadmin.withdrawals.status.update', $item) }}" method="POST" class="space-y-2">
                                    @csrf
                                    <select name="status" class="h-8 w-full rounded border border-[#3a2f1c] bg-[#101010] px-2 text-xs text-[#E7D8B0]">
                                        @foreach (['processing', 'approved', 'rejected'] as $statusOption)
                                            <option value="{{ $statusOption }}" @selected($item->status === $statusOption)>{{ ucfirst($statusOption) }}</option>
                                        @endforeach
                                    </select>
                                    <input name="payout_reference" value="{{ $item->payout_reference }}" placeholder="Payout ref (for approved)" class="h-8 w-full rounded border border-[#3a2f1c] bg-[#101010] px-2 text-xs text-[#E7D8B0]">
                                    @if (strtolower((string) $item->payout_method) === 'custom')
                                        <input type="datetime-local" name="payout_sent_at" value="{{ $item->payout_sent_at ? $item->payout_sent_at->format('Y-m-d\\TH:i') : '' }}" class="h-8 w-full rounded border border-[#3a2f1c] bg-[#101010] px-2 text-xs text-[#E7D8B0]">
                                    @endif
                                    <input name="rejection_reason" value="{{ $item->rejection_reason }}" placeholder="Rejection reason (for rejected)" class="h-8 w-full rounded border border-[#3a2f1c] bg-[#101010] px-2 text-xs text-[#E7D8B0]">
                                    <button class="rounded border border-[#D4AF37]/40 bg-[#1a150d] px-2 py-1 text-xs text-[#EFD792]">Update</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-5 text-center text-[#BCA97D]">No withdrawal requests yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $withdrawalRequests->links() }}</div>
    </div>
</section>
@endsection
