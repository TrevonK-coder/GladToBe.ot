<?php

namespace App\Notifications;

use App\Models\VendorSupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomerSupportTicketStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly VendorSupportTicket $ticket,
        private readonly string $fromStatus,
        private readonly string $toStatus,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Support Ticket Status Updated',
            'message' => 'Your support ticket "' . $this->ticket->subject . '" changed from ' . ucfirst($this->fromStatus) . ' to ' . ucfirst($this->toStatus) . '.',
            'action_url' => route('customer.support.inbox'),
            'action_label' => 'Open Inbox',
            'ticket_id' => $this->ticket->id,
            'ticket_subject' => $this->ticket->subject,
            'from_status' => $this->fromStatus,
            'to_status' => $this->toStatus,
        ];
    }
}
