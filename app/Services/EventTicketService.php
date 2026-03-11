<?php

namespace App\Services;

use App\Models\TicketAuditLog;
use App\Models\TicketInstance;
use App\Models\User;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EventTicketService
{
    public function __construct(private readonly TicketQrCodeService $qrCodeService)
    {
    }

    public function issueForOrder(VendorOrder $order): void
    {
        $order->loadMissing(['product', 'customer']);

        $product = $order->product;
        if (! $this->isEventTicketProduct($product)) {
            return;
        }

        $existing = TicketInstance::query()->where('order_id', $order->id)->count();
        if ($existing > 0) {
            return;
        }

        $quantity = max(1, (int) $order->quantity);
        for ($i = 0; $i < $quantity; $i++) {
            $ticketCode = $this->generateTicketCode($product, $order, $i + 1);
            $qrPayload = $this->buildQrPayload($ticketCode);

            $ticket = TicketInstance::query()->create([
                'event_id' => (int) $product->event_id,
                'product_id' => (int) $product->id,
                'order_id' => (int) $order->id,
                'user_id' => $order->customer_user_id,
                'ticket_code' => $ticketCode,
                'qr_code' => $qrPayload,
                'status' => in_array((string) $order->payment_status, ['paid'], true) ? 'valid' : 'reserved',
                'meta' => [
                    'ticket_index' => $i + 1,
                    'ticket_name' => (string) $product->name,
                    'order_number' => (string) $order->order_number,
                ],
            ]);

            $this->writeAudit($ticket, 'ticket_issued', null, [
                'status' => $ticket->status,
                'ticket_index' => $i + 1,
            ]);
        }
    }

    public function activateForOrder(VendorOrder $order): void
    {
        $order->loadMissing(['product', 'customer']);
        if (! $this->isEventTicketProduct($order->product)) {
            return;
        }

        $tickets = TicketInstance::query()
            ->where('order_id', $order->id)
            ->where('status', 'reserved')
            ->get();

        foreach ($tickets as $ticket) {
            $ticket->update(['status' => 'valid']);
            $this->writeAudit($ticket, 'ticket_activated', null, [
                'from_status' => 'reserved',
                'to_status' => 'valid',
            ]);
        }
    }

    public function sendTicketsToCustomer(VendorOrder $order): void
    {
        $order->loadMissing(['product.event', 'customer']);

        if (! $this->isEventTicketProduct($order->product)) {
            return;
        }

        $recipientEmail = (string) ($order->customer_email ?: ($order->customer?->email ?? ''));
        if ($recipientEmail === '') {
            return;
        }

        $tickets = TicketInstance::query()
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->get();

        if ($tickets->isEmpty()) {
            return;
        }

        $event = $order->product?->event;
        $eventName = $event?->title ?: 'GTB Event';
        $eventDate = $event?->start_at?->format('d M Y, H:i') ?: 'TBA';
        $location = $event?->location_name ?: 'Venue TBA';

        $ticketRows = $tickets->map(function (TicketInstance $ticket) {
            $qrLink = $this->qrPreviewUrlForTicket($ticket);

            return '<tr>'
                . '<td style="padding:8px;border:1px solid #ddd;">' . e($ticket->ticket_code) . '</td>'
                . '<td style="padding:8px;border:1px solid #ddd;text-transform:uppercase;">' . e($ticket->status) . '</td>'
                . '<td style="padding:8px;border:1px solid #ddd;"><a href="' . e($qrLink) . '">Open QR</a></td>'
                . '</tr>';
        })->implode('');

        $html = '<div style="font-family:Arial,sans-serif;color:#222;line-height:1.6;">'
            . '<h2 style="margin:0 0 12px;">Your GTB Event Tickets</h2>'
            . '<p><strong>Event:</strong> ' . e($eventName) . '<br>'
            . '<strong>Date:</strong> ' . e($eventDate) . '<br>'
            . '<strong>Location:</strong> ' . e($location) . '</p>'
            . '<p>Order: <strong>' . e((string) $order->order_number) . '</strong></p>'
            . '<table style="width:100%;border-collapse:collapse;margin-top:12px;">'
            . '<thead><tr>'
            . '<th style="padding:8px;border:1px solid #ddd;text-align:left;">Ticket Code</th>'
            . '<th style="padding:8px;border:1px solid #ddd;text-align:left;">Status</th>'
            . '<th style="padding:8px;border:1px solid #ddd;text-align:left;">QR</th>'
            . '</tr></thead><tbody>' . $ticketRows . '</tbody></table>'
            . '<p style="margin-top:12px;font-size:12px;color:#666;">Present your QR/ticket code at the venue for entry validation.</p>'
            . '</div>';

        Mail::html($html, function ($message) use ($order, $recipientEmail) {
            $message->to($recipientEmail, (string) ($order->customer_name ?: 'GTB Customer'));
            $message->subject('GTB Tickets - ' . (string) $order->order_number);
        });

        foreach ($tickets as $ticket) {
            $this->writeAudit($ticket, 'ticket_email_sent', null, [
                'recipient_email' => $recipientEmail,
            ]);
        }
    }

    public function checkInByCode(string $ticketCode, User $staffUser, ?int $eventId = null): array
    {
        $ticket = TicketInstance::query()
            ->with(['event', 'product', 'order'])
            ->where('ticket_code', trim($ticketCode))
            ->first();

        if (! $ticket) {
            $this->writeAudit(null, 'checkin_failed', $staffUser, [
                'reason' => 'Ticket code not found.',
                'ticket_code' => trim($ticketCode),
                'event_id' => $eventId,
            ]);

            return ['success' => false, 'message' => 'Ticket code not found.'];
        }

        if ($eventId && (int) $ticket->event_id !== (int) $eventId) {
            $this->writeAudit($ticket, 'checkin_failed', $staffUser, [
                'reason' => 'Ticket does not belong to this event.',
                'requested_event_id' => $eventId,
            ]);
            return ['success' => false, 'message' => 'Ticket does not belong to this event.'];
        }

        if ($staffUser->role === 'vendor' && (int) ($ticket->event?->user_id ?? 0) !== (int) $staffUser->id) {
            $this->writeAudit($ticket, 'checkin_failed', $staffUser, [
                'reason' => 'Vendor attempted check-in for non-owned event.',
            ]);
            return ['success' => false, 'message' => 'You can only check in tickets for your own events.'];
        }

        if (! in_array((string) $staffUser->role, ['vendor', 'admin', 'superadmin'], true)) {
            $this->writeAudit($ticket, 'checkin_failed', $staffUser, [
                'reason' => 'Actor role has no check-in access.',
            ]);
            return ['success' => false, 'message' => 'You do not have access to ticket check-in.'];
        }

        if ((string) $ticket->status === 'used') {
            $this->writeAudit($ticket, 'checkin_failed', $staffUser, [
                'reason' => 'Ticket already used.',
                'used_at' => optional($ticket->checkin_time)->toISOString(),
            ]);
            return ['success' => false, 'message' => 'Ticket already used at ' . optional($ticket->checkin_time)->format('d M Y H:i') . '.'];
        }

        if (! in_array((string) $ticket->status, ['valid'], true)) {
            $this->writeAudit($ticket, 'checkin_failed', $staffUser, [
                'reason' => 'Ticket status is not valid.',
                'status' => (string) $ticket->status,
            ]);
            return ['success' => false, 'message' => 'Ticket is not active for entry. Current status: ' . $ticket->status . '.'];
        }

        $ticket->update([
            'status' => 'used',
            'checkin_time' => now(),
            'checked_in_by' => $staffUser->id,
        ]);

        $this->writeAudit($ticket->fresh(), 'checkin_success', $staffUser, [
            'from_status' => 'valid',
            'to_status' => 'used',
        ]);

        return [
            'success' => true,
            'message' => 'Ticket check-in successful.',
            'ticket' => $ticket->fresh(['event', 'product', 'order']),
        ];
    }

    public function transferTicket(TicketInstance $ticket, User $actor, string $targetEmail, ?string $reason = null): array
    {
        $ticket->loadMissing(['event', 'holder']);

        if (! $this->canManageTicket($ticket, $actor)) {
            return ['success' => false, 'message' => 'You do not have permission to transfer this ticket.'];
        }

        if (in_array((string) $ticket->status, ['used', 'cancelled'], true)) {
            return ['success' => false, 'message' => 'Used or cancelled tickets cannot be transferred.'];
        }

        $target = User::query()->whereRaw('LOWER(email) = ?', [Str::lower(trim($targetEmail))])->first();
        if (! $target) {
            return ['success' => false, 'message' => 'Target user email does not exist on GTB.'];
        }

        $fromUserId = $ticket->user_id;
        if ((int) $fromUserId === (int) $target->id) {
            return ['success' => false, 'message' => 'Ticket already belongs to that user.'];
        }

        $ticket->update([
            'user_id' => $target->id,
            'meta' => array_merge((array) $ticket->meta, [
                'last_transfer_at' => now()->toISOString(),
                'last_transfer_by' => $actor->id,
                'last_transfer_reason' => $reason,
            ]),
        ]);

        $this->writeAudit($ticket->fresh(), 'ticket_transferred', $actor, [
            'reason' => $reason,
            'from_email' => optional($ticket->holder)->email,
            'to_email' => $target->email,
        ], $fromUserId, $target->id);

        return ['success' => true, 'message' => 'Ticket transferred successfully.'];
    }

    public function revokeTicket(TicketInstance $ticket, User $actor, ?string $reason = null): array
    {
        $ticket->loadMissing('event');

        if (! $this->canManageTicket($ticket, $actor)) {
            return ['success' => false, 'message' => 'You do not have permission to revoke this ticket.'];
        }

        if ((string) $ticket->status === 'cancelled') {
            return ['success' => false, 'message' => 'Ticket is already revoked/cancelled.'];
        }

        $fromStatus = (string) $ticket->status;
        $ticket->update([
            'status' => 'cancelled',
            'meta' => array_merge((array) $ticket->meta, [
                'revoked_at' => now()->toISOString(),
                'revoked_by' => $actor->id,
                'revoke_reason' => $reason,
            ]),
        ]);

        $this->writeAudit($ticket->fresh(), 'ticket_revoked', $actor, [
            'reason' => $reason,
            'from_status' => $fromStatus,
            'to_status' => 'cancelled',
        ], $ticket->user_id, $ticket->user_id);

        return ['success' => true, 'message' => 'Ticket revoked successfully.'];
    }

    private function isEventTicketProduct(?VendorProduct $product): bool
    {
        return $product
            && (string) $product->product_type === 'event_ticket'
            && (int) $product->event_id > 0;
    }

    private function generateTicketCode(VendorProduct $product, VendorOrder $order, int $index): string
    {
        $prefix = trim((string) ($product->ticket_code_prefix ?: 'GTB'));
        $prefix = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $prefix), 10, ''));

        return $prefix
            . '-' . Str::upper(Str::random(4))
            . '-' . (string) $order->id
            . '-' . (string) $index;
    }

    private function buildQrPayload(string $ticketCode): string
    {
        // Persist a deterministic payload which can be rendered into a QR image in UI/email.
        return 'GTB:TICKET:' . $ticketCode;
    }

    public function qrPreviewUrlForTicket(TicketInstance $ticket): string
    {
        return route('tickets.qr', [
            'ticket' => $ticket->id,
            'token' => $this->qrCodeService->tokenForCode((string) $ticket->ticket_code),
        ]);
    }

    private function canManageTicket(TicketInstance $ticket, User $actor): bool
    {
        if (in_array((string) $actor->role, ['admin', 'superadmin'], true)) {
            return true;
        }

        return (string) $actor->role === 'vendor'
            && (int) ($ticket->event?->user_id ?? 0) === (int) $actor->id;
    }

    private function writeAudit(?TicketInstance $ticket, string $action, ?User $actor = null, array $meta = [], ?int $fromUserId = null, ?int $toUserId = null): void
    {
        TicketAuditLog::query()->create([
            'ticket_instance_id' => $ticket?->id,
            'event_id' => $ticket?->event_id,
            'order_id' => $ticket?->order_id,
            'action' => $action,
            'actor_user_id' => $actor?->id,
            'actor_role' => $actor?->role ?? 'system',
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'meta' => $meta,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
