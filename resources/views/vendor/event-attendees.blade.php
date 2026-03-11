@extends('layouts.app')

@section('title', 'GTB Vendor | Event Attendees')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('vendor.partials.nav')

    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-[#F4E8C0]">{{ $event->title }} Attendees</h2>
                <p class="mt-1 text-sm text-[#BCA97D]">Check ticket codes and manage entry verification.</p>
            </div>
            <a href="{{ route('vendor.events.index') }}" class="lux-btn-secondary px-4 py-2 text-sm">Back to Events</a>
        </div>

        <div class="mt-3 flex justify-end">
            <a href="{{ route('vendor.events.audits.export', $event) }}" class="rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 py-1.5 text-xs text-[#E8D39B] hover:text-[#F3E2B6]">Export Audit CSV</a>
        </div>

        @if ($errors->has('ticket_ops'))
            <div class="mt-3 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-3 py-2 text-xs text-[#F2B9B9]">{{ $errors->first('ticket_ops') }}</div>
        @endif

        <form action="{{ route('vendor.events.checkin') }}" method="POST" class="mt-4 flex flex-wrap items-center gap-2 rounded-lg border border-[#2f2618] bg-[#111111] p-3">
            @csrf
            <input type="hidden" name="event_id" value="{{ $event->id }}">
            <input name="ticket_code" required placeholder="Scan or enter ticket code" class="h-10 flex-1 rounded-lg border border-[#3a2f1c] bg-[#0f0f0f] px-3 text-sm text-[#F7EFD8]">
            <button class="lux-btn-primary h-10 rounded-lg px-4 text-sm">Check In</button>
        </form>

        <div class="mt-4 rounded-lg border border-[#2f2618] bg-[#111111] p-3" x-data="gtbVendorScanner('{{ route('vendor.events.checkin') }}', {{ (int) $event->id }})">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs uppercase tracking-[0.14em] text-[#9f8f67]">Camera Scanner (Vendor)</p>
                <div class="flex items-center gap-2 text-xs">
                    <span class="rounded-full border px-2 py-0.5" :class="isOffline ? 'border-[#B22222]/60 bg-[#2a1010] text-[#F2B9B9]' : 'border-[#2d8a41]/50 bg-[#102015] text-[#9fdfae]'" x-text="isOffline ? 'Offline mode active' : 'Online'"></span>
                    <span class="rounded-full border border-[#3a2f1c] bg-[#0f0f0f] px-2 py-0.5 text-[#BCA97D]">Queued: <span x-text="queue.length"></span></span>
                    <button type="button" @click="flushQueue()" class="rounded border border-[#3a2f1c] px-2 py-1 text-[#D8C79C]">Sync Queue</button>
                    <button type="button" @click="clearQueue()" :disabled="queue.length < 1" class="rounded border border-[#B22222]/50 px-2 py-1 text-[#F2B9B9] disabled:cursor-not-allowed disabled:opacity-50">Clear Queue</button>
                    <button type="button" @click="exportQueueJson()" :disabled="queue.length < 1" class="rounded border border-[#3a2f1c] px-2 py-1 text-[#D8C79C] disabled:cursor-not-allowed disabled:opacity-50">Export Queue JSON</button>
                </div>
            </div>
            <div class="mt-2 h-64 overflow-hidden rounded border border-[#3a2f1c]" id="vendor-qr-reader"></div>
            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                <button type="button" @click="start()" class="rounded border border-[#2d8a41]/50 px-2 py-1 text-[#9fdfae]">Start Camera</button>
                <button type="button" @click="stop()" class="rounded border border-[#B22222]/50 px-2 py-1 text-[#F2B9B9]">Stop Camera</button>
                <span class="text-[#BCA97D]" x-text="status"></span>
            </div>
            <div class="mt-3" x-show="queue.length > 0">
                <p class="text-[11px] uppercase tracking-[0.12em] text-[#9f8f67]">Queued Items</p>
                <div class="mt-1 max-h-28 space-y-1 overflow-y-auto rounded border border-[#2f2618] bg-[#0f0f0f] p-2 text-[11px] text-[#BCA97D]">
                    <template x-for="(item, idx) in queue" :key="idx">
                        <div class="rounded border border-[#2f2618] bg-[#111111] px-2 py-1">
                            <p><span class="text-[#D8C79C]">Code:</span> <span x-text="item.ticket_code"></span></p>
                            <p><span class="text-[#D8C79C]">Queued:</span> <span x-text="formatQueuedAt(item.queued_at)"></span></p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                        <th class="px-3 py-2">Ticket</th>
                        <th class="px-3 py-2">Holder</th>
                        <th class="px-3 py-2">Order</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Checkin</th>
                        <th class="px-3 py-2">Actions</th>
                        <th class="px-3 py-2">Audit Trail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                            <td class="px-3 py-2 font-mono text-xs">{{ $ticket->ticket_code }}</td>
                            <td class="px-3 py-2 text-xs">{{ optional($ticket->holder)->name ?: '-' }}<br>{{ optional($ticket->holder)->email ?: '-' }}</td>
                            <td class="px-3 py-2 text-xs">{{ optional($ticket->order)->order_number }}</td>
                            <td class="px-3 py-2 uppercase">{{ $ticket->status }}</td>
                            <td class="px-3 py-2 text-xs text-[#B8A679]">{{ optional($ticket->checkin_time)->format('d M Y H:i') ?: '-' }}</td>
                            <td class="px-3 py-2 text-xs">
                                <details>
                                    <summary class="cursor-pointer text-[#E8D39B]">Transfer / Revoke</summary>
                                    <div class="mt-2 grid gap-2">
                                        <form method="POST" action="{{ route('vendor.events.tickets.transfer', $ticket) }}" class="flex gap-2">
                                            @csrf
                                            <input type="email" name="target_email" placeholder="new-owner@email.com" class="h-8 flex-1 rounded border border-[#3a2f1c] bg-[#0f0f0f] px-2 text-[11px] text-[#F7EFD8]" required>
                                            <input type="text" name="reason" placeholder="Reason" class="h-8 w-32 rounded border border-[#3a2f1c] bg-[#0f0f0f] px-2 text-[11px] text-[#F7EFD8]">
                                            <button class="rounded border border-[#3a2f1c] px-2 text-[11px] text-[#D8C79C]">Transfer</button>
                                        </form>
                                        <form method="POST" action="{{ route('vendor.events.tickets.revoke', $ticket) }}" class="flex gap-2" onsubmit="return confirm('Revoke this ticket?')">
                                            @csrf
                                            <input type="text" name="reason" placeholder="Revocation reason" class="h-8 flex-1 rounded border border-[#3a2f1c] bg-[#0f0f0f] px-2 text-[11px] text-[#F7EFD8]">
                                            <button class="rounded border border-[#B22222]/50 px-2 text-[11px] text-[#F2B9B9]">Revoke</button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                            <td class="px-3 py-2 text-[11px] text-[#B8A679]">
                                <details>
                                    <summary class="cursor-pointer text-[#E8D39B]">View Activity</summary>
                                    <div class="mt-2 max-h-44 space-y-1 overflow-y-auto rounded border border-[#2f2618] bg-[#0f0f0f] p-2">
                                        @forelse($ticket->audits->sortByDesc('id')->take(12) as $log)
                                            <div class="rounded border border-[#2f2618] bg-[#111111] p-1.5">
                                                <p class="uppercase text-[#D8C79C]">{{ str_replace('_', ' ', $log->action) }}</p>
                                                <p>{{ optional($log->created_at)->format('d M Y H:i:s') }} · {{ optional($log->actor)->name ?: ($log->actor_role ?: 'system') }}</p>
                                                @if($log->fromUser || $log->toUser)
                                                    <p>From: {{ optional($log->fromUser)->email ?: '-' }} -> To: {{ optional($log->toUser)->email ?: '-' }}</p>
                                                @endif
                                            </div>
                                        @empty
                                            <p>No audit entries yet.</p>
                                        @endforelse
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-[#BCA97D]">No tickets yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $tickets->links() }}</div>
    </div>
</section>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
function gtbVendorScanner(checkinUrl, eventId) {
    return {
        html5Scanner: null,
        queue: JSON.parse(localStorage.getItem('gtb_checkin_queue_vendor') || '[]'),
        isOffline: !navigator.onLine,
        status: 'Scanner idle',
        isRunning: false,
        init() {
            window.addEventListener('offline', () => this.setOnlineState(false));
            window.addEventListener('online', () => this.setOnlineState(true));
            window.addEventListener('online', () => this.flushQueue());
            this.setOnlineState(navigator.onLine);
            this.flushQueue();
        },
        setOnlineState(isOnline) {
            this.isOffline = !isOnline;
        },
        formatQueuedAt(value) {
            if (!value) return 'Unknown';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) {
                return String(value);
            }
            return date.toLocaleString();
        },
        exportQueueJson() {
            if (this.queue.length < 1) {
                return;
            }

            const blob = new Blob([JSON.stringify(this.queue, null, 2)], { type: 'application/json;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `gtb-vendor-checkin-queue-event-${eventId}-${new Date().toISOString().replace(/[:.]/g, '-')}.json`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            this.status = 'Queued scans exported to JSON';
        },
        clearQueue() {
            if (this.queue.length < 1) {
                return;
            }

            if (!window.confirm('Clear all queued scans? Unsynced check-ins will be lost.')) {
                return;
            }

            this.queue = [];
            localStorage.setItem('gtb_checkin_queue_vendor', JSON.stringify(this.queue));
            this.status = 'Queue cleared';
        },
        async start() {
            if (this.isRunning || typeof Html5Qrcode === 'undefined') return;
            this.html5Scanner = new Html5Qrcode('vendor-qr-reader');
            try {
                await this.html5Scanner.start({ facingMode: 'environment' }, { fps: 8, qrbox: 240 }, (decodedText) => this.handleCode(decodedText), () => {});
                this.isRunning = true;
                this.status = 'Scanner active';
            } catch (error) {
                this.status = 'Camera start failed';
            }
        },
        async stop() {
            if (!this.isRunning || !this.html5Scanner) return;
            await this.html5Scanner.stop();
            await this.html5Scanner.clear();
            this.isRunning = false;
            this.status = 'Scanner stopped';
        },
        async handleCode(ticketCode) {
            const cleanCode = String(ticketCode || '').trim();
            if (!cleanCode) return;

            if (!navigator.onLine) {
                this.enqueue(cleanCode);
                this.status = 'Offline: check-in queued';
                return;
            }

            try {
                const response = await fetch(checkinUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ ticket_code: cleanCode, event_id: eventId }),
                });
                const payload = await response.json();
                this.status = payload.message || (response.ok ? 'Check-in successful' : 'Check-in failed');
                if (response.ok) {
                    window.location.reload();
                }
            } catch (error) {
                this.enqueue(cleanCode);
                this.status = 'Network issue: check-in queued';
            }
        },
        enqueue(ticketCode) {
            this.queue.push({ ticket_code: ticketCode, event_id: eventId, queued_at: new Date().toISOString(), checkin_url: checkinUrl });
            localStorage.setItem('gtb_checkin_queue_vendor', JSON.stringify(this.queue));
        },
        async flushQueue() {
            if (!navigator.onLine || this.queue.length < 1) return;
            const remaining = [];
            for (const item of this.queue) {
                try {
                    const response = await fetch(item.checkin_url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ ticket_code: item.ticket_code, event_id: item.event_id }),
                    });
                    if (!response.ok) remaining.push(item);
                } catch (error) {
                    remaining.push(item);
                }
            }
            this.queue = remaining;
            localStorage.setItem('gtb_checkin_queue_vendor', JSON.stringify(this.queue));
            if (remaining.length < 1) {
                this.status = 'Offline queue synced successfully';
                window.location.reload();
            }
        },
    }
}
</script>
@endsection
