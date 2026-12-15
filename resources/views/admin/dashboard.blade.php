@extends('layouts.app')

@section('title', 'GTB Admin | Dashboard')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('admin.partials.nav', [
        'title' => 'Operations & Vendor Management',
        'subtitle' => 'Access in this dashboard depends on permissions assigned by superadmin.',
        'active' => 'dashboard',
    ])

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('admin.vendors.index') }}" class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4 transition hover:border-[#E74F98]/40">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Vendors</p>
            <p class="mt-1 text-sm text-[#C4B9B0]">Directory & approvals</p>
        </a>
        <a href="{{ route('admin.customers.index') }}" class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4 transition hover:border-[#E74F98]/40">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Customers</p>
            <p class="mt-1 text-sm text-[#C4B9B0]">Profiles & verification</p>
        </a>
        <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4 transition hover:border-[#E74F98]/40">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Orders</p>
            <p class="mt-1 text-sm text-[#C4B9B0]">Lifecycle oversight</p>
        </a>
        <a href="{{ route('admin.support.index') }}" class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4 transition hover:border-[#E74F98]/40">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Support</p>
            <p class="mt-1 text-sm text-[#C4B9B0]">Ticket operations</p>
        </a>
        <a href="{{ route('admin.insights.index') }}" class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4 transition hover:border-[#E74F98]/40">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Insights</p>
            <p class="mt-1 text-sm text-[#C4B9B0]">KPIs & performance</p>
        </a>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Total Vendors</p>
            <p class="mt-2 text-3xl font-bold text-[#D4C7BB]">{{ $vendors->count() }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Approved Vendors</p>
            <p class="mt-2 text-3xl font-bold text-[#D4C7BB]">{{ $vendors->whereNotNull('vendor_approved_at')->count() }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8B807B]">Pending Vendors</p>
            <p class="mt-2 text-3xl font-bold text-[#D4C7BB]">{{ $vendors->whereNull('vendor_approved_at')->count() }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Commission Settings</h2>
            <p class="mt-2 text-sm text-[#A89C91]">Current: <span class="text-[#F094C1]">{{ $commissionMode === 'monthly' ? 'Monthly (Ksh)' : 'Per sale (%)' }} = {{ $commissionValue }}</span></p>

            @if ($canManageCommission)
                <form action="{{ route('admin.commission.update') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Mode</label>
                        <select name="commission_mode" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                            <option value="per_sale" @selected($commissionMode === 'per_sale')>Per sale (%)</option>
                            <option value="monthly" @selected($commissionMode === 'monthly')>Monthly flat fee (Ksh)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Value</label>
                        <input type="number" step="0.01" min="0" name="commission_value" value="{{ $commissionValue }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    </div>
                    <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Update settings</button>
                </form>
            @else
                <p class="mt-4 text-sm text-[#B0A69D]">You do not have permission to modify commission settings.</p>
            @endif
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Vendor Approvals</h2>
            @if ($canApproveVendors)
                <div class="mt-4 max-h-[420px] space-y-3 overflow-y-auto pr-1">
                    @foreach ($vendors as $vendor)
                        <form action="{{ route('admin.vendors.approval.update', $vendor) }}" method="POST" class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                            @csrf
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[#E3DAD2]">{{ $vendor->name }}</p>
                                    <p class="text-xs text-[#A19690]">{{ $vendor->email }} · {{ $vendor->vendor_store_name }}</p>
                                </div>
                                <input type="hidden" name="approved" value="{{ $vendor->vendor_approved_at ? 0 : 1 }}">
                                <button class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 py-1.5 text-xs font-semibold text-[#CEC0B3]">
                                    {{ $vendor->vendor_approved_at ? 'Unapprove' : 'Approve' }}
                                </button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-sm text-[#B0A69D]">You do not have permission to approve vendors.</p>
            @endif
        </div>
    </div>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Notifications Settings</h2>
        <p class="mt-2 text-sm text-[#A89C91]">Control anti-spam behavior for customer support ticket status updates.</p>

        @if ($canManageCommission)
            <form action="{{ route('admin.notifications.update') }}" method="POST" class="mt-4 space-y-4 max-w-xl">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Support Status Notification Throttle (minutes)</label>
                    <input type="number" min="1" max="1440" name="support_status_notify_throttle_minutes" value="{{ $supportStatusNotifyThrottleMinutes }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <p class="mt-1 text-xs text-[#8B807B]">Duplicate notifications with the same target status are suppressed during this window.</p>
                </div>
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">Save notification settings</button>
            </form>
        @else
            <p class="mt-4 text-sm text-[#B0A69D]">You do not have permission to modify notification settings.</p>
        @endif
    </div>

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Withdrawal Requests</h2>
        <p class="mt-1 text-sm text-[#A89C91]">Approve, reject, or mark processing. Vendors are notified automatically.</p>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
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
                        <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                            <td class="px-3 py-2">
                                <p class="text-sm font-semibold">{{ optional($item->user)->vendor_store_name ?: optional($item->user)->name }}</p>
                                <p class="text-xs text-[#A19690]">{{ optional($item->user)->email }}</p>
                            </td>
                            <td class="px-3 py-2">Ksh {{ number_format($item->amount) }}</td>
                            <td class="px-3 py-2 uppercase">{{ $item->payout_method }}</td>
                            <td class="px-3 py-2 uppercase">{{ $item->status }}</td>
                            <td class="px-3 py-2 text-xs text-[#A19690]">
                                @if ($item->payout_reference)
                                    <p>Ref: {{ $item->payout_reference }}</p>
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
                            </td>
                            <td class="px-3 py-2">
                                <form action="{{ route('admin.withdrawals.status.update', $item) }}" method="POST" class="space-y-2">
                                    @csrf
                                    <select name="status" class="h-8 w-full rounded border border-[#312531] bg-[#101010] px-2 text-xs text-[#D5CBC2]">
                                        @foreach (['processing', 'approved', 'rejected'] as $statusOption)
                                            <option value="{{ $statusOption }}" @selected($item->status === $statusOption)>{{ ucfirst($statusOption) }}</option>
                                        @endforeach
                                    </select>
                                    <input name="payout_reference" value="{{ $item->payout_reference }}" placeholder="Payout ref (for approved)" class="h-8 w-full rounded border border-[#312531] bg-[#101010] px-2 text-xs text-[#D5CBC2]">
                                    @if (strtolower((string) $item->payout_method) === 'custom')
                                        <input type="datetime-local" name="payout_sent_at" value="{{ $item->payout_sent_at ? $item->payout_sent_at->format('Y-m-d\\TH:i') : '' }}" class="h-8 w-full rounded border border-[#312531] bg-[#101010] px-2 text-xs text-[#D5CBC2]">
                                    @endif
                                    <input name="rejection_reason" value="{{ $item->rejection_reason }}" placeholder="Rejection reason (for rejected)" class="h-8 w-full rounded border border-[#312531] bg-[#101010] px-2 text-xs text-[#D5CBC2]">
                                    <button class="rounded border border-[#E74F98]/40 bg-[#161116] px-2 py-1 text-xs text-[#CEC0B3]">Update</button>
                                </form>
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
