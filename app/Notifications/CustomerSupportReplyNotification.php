<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\VendorSupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomerSupportReplyNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly VendorSupportTicket $ticket,
        private readonly User $sender,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Reply on Support Ticket',
            'message' => $this->sender->name . ' replied to your support ticket: ' . $this->ticket->subject,
            'action_url' => route('customer.support.inbox'),
            'action_label' => 'Open Inbox',
            'ticket_id' => $this->ticket->id,
            'ticket_subject' => $this->ticket->subject,
            'sender_user_id' => $this->sender->id,
            'sender_name' => $this->sender->name,
        ];
    }
}
