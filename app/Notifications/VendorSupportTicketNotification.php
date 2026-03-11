<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\VendorOrder;
use App\Models\VendorSupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VendorSupportTicketNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly VendorSupportTicket $ticket,
        private readonly VendorOrder $order,
        private readonly User $customer,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Customer Issue Reported',
            'message' => $this->customer->name . ' reported an issue for order ' . $this->order->order_number . '.',
            'action_url' => route('vendor.support', [
                'source' => 'order',
                'entity_id' => $this->order->id,
            ]),
            'action_label' => 'Open Support',
            'ticket_id' => $this->ticket->id,
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'customer_user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
        ];
    }
}
