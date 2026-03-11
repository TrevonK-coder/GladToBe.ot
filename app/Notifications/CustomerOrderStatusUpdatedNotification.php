<?php

namespace App\Notifications;

use App\Models\VendorOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerOrderStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly VendorOrder $order,
        private readonly string $fromStatus,
        private readonly string $toStatus,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Order Status Updated',
            'message' => 'Your order ' . $this->order->order_number . ' changed from ' . ucfirst($this->fromStatus) . ' to ' . ucfirst($this->toStatus) . '.',
            'action_url' => route('customer.orders.show', ['order' => $this->order->id]),
            'action_label' => 'View Order',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'from_status' => $this->fromStatus,
            'to_status' => $this->toStatus,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Order ' . $this->order->order_number . ' status updated')
            ->greeting('Hi ' . ($notifiable->name ?? 'Customer') . ',')
            ->line('Your order status has been updated.')
            ->line('Order: ' . $this->order->order_number)
            ->line('From: ' . ucfirst($this->fromStatus))
            ->line('To: ' . ucfirst($this->toStatus))
            ->action('View Order', route('customer.orders.show', ['order' => $this->order->id]))
            ->line('Thank you for shopping with GTB.');
    }
}
