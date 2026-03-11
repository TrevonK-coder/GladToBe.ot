<?php

namespace App\Notifications;

use App\Models\VendorOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VendorNewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly VendorOrder $order)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Order Received',
            'message' => 'Order ' . $this->order->order_number . ' for Ksh ' . number_format((int) $this->order->total_amount) . ' has been recorded.',
            'action_url' => route('vendor.orders'),
            'action_label' => 'View Orders',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
        ];
    }
}
