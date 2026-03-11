@extends('layouts.app')

@section('title', 'GTB Superadmin | Payment Transactions')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10 space-y-6">
    @include('superadmin.partials.nav', [
        'title' => 'Payment Transactions',
        'subtitle' => 'Track M-Pesa transaction state by status and reference.',
        'active' => 'payment-transactions',
    ])

    <form method="GET" class="grid gap-2 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-3 md:grid-cols-12">
        <select name="status" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-4">
            @foreach (['all' => 'All statuses', 'initiating' => 'Initiating', 'initiated' => 'Initiated', 'pending_confirmation' => 'Pending Confirmation', 'paid' => 'Paid', 'failed' => 'Failed'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input name="reference" list="superadmin-payment-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['reference'] ?? '' }}" placeholder="Order number or M-Pesa reference" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-8">
        <datalist id="superadmin-payment-search-suggestions">
            @foreach($transactions as $suggestionTx)
                <option value="{{ $suggestionTx->order_number }}"></option>
                @if($suggestionTx->payment_reference)
                    <option value="{{ $suggestionTx->payment_reference }}"></option>
                @endif
                @if(data_get($suggestionTx->payment_meta, 'mpesa_receipt_number'))
                    <option value="{{ data_get($suggestionTx->payment_meta, 'mpesa_receipt_number') }}"></option>
                @endif
            @endforeach
        </datalist>
    </form>

    <div class="overflow-x-auto rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <table class="min-w-full text-sm text-[#E7D8B0]">
            <thead>
                <tr class="text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                    <th class="px-3 py-3">Order</th>
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Vendor</th>
                    <th class="px-3 py-3">Amount</th>
                    <th class="px-3 py-3">Payment Status</th>
                    <th class="px-3 py-3">Reference</th>
                    <th class="px-3 py-3">M-Pesa Receipt</th>
                    <th class="px-3 py-3">Placed</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $transaction)
                    <tr class="border-t border-[#2f2618]">
                        <td class="px-3 py-3 text-[#F4E8C0]">{{ $transaction->order_number }}</td>
                        <td class="px-3 py-3">{{ optional($transaction->customer)->name ?: $transaction->customer_name }}</td>
                        <td class="px-3 py-3">{{ optional($transaction->user)->vendor_store_name ?: optional($transaction->user)->name ?: 'N/A' }}</td>
                        <td class="px-3 py-3">Ksh {{ number_format((int) $transaction->total_amount) }}</td>
                        <td class="px-3 py-3 uppercase">{{ $transaction->payment_status }}</td>
                        <td class="px-3 py-3 text-xs text-[#B8A679]">{{ $transaction->payment_reference ?: '—' }}</td>
                        <td class="px-3 py-3 text-xs text-[#B8A679]">{{ data_get($transaction->payment_meta, 'mpesa_receipt_number') ?: data_get($transaction->payment_meta, 'receipt_number') ?: '—' }}</td>
                        <td class="px-3 py-3 text-xs text-[#B8A679]">{{ optional($transaction->placed_at)->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-3 py-8 text-center text-[#BCA97D]">No M-Pesa transactions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $transactions->links() }}</div>
</section>
@endsection
