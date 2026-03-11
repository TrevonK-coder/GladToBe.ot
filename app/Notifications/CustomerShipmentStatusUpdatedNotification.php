<?php

namespace App\Notifications;

use App\Models\OrderShipment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerShipmentStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly OrderShipment $shipment,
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
        $order = $this->shipment->order;

        return [
            'title' => 'Shipment Status Updated',
            'message' => 'Shipment for order ' . ($order?->order_number ?? '#') . ' changed from ' . ucfirst(str_replace('_', ' ', $this->fromStatus)) . ' to ' . ucfirst(str_replace('_', ' ', $this->toStatus)) . '.',
            'action_url' => $order ? route('customer.orders.show', ['order' => $order->id]) : route('customer.orders'),
            'action_label' => 'Track Order',
            'order_id' => $order?->id,
            'order_number' => $order?->order_number,
            'shipment_id' => $this->shipment->id,
            'from_status' => $this->fromStatus,
            'to_status' => $this->toStatus,
            'tracking_number' => $this->shipment->tracking_number,
            'current_location' => $this->shipment->current_location,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->shipment->order;
        $trackingLine = $this->shipment->tracking_number
            ? ('Tracking number: ' . $this->shipment->tracking_number)
            : 'Tracking number will appear once available.';

        return (new MailMessage)
            ->subject('Shipment update for order ' . ($order?->order_number ?? '#'))
            ->greeting('Hi ' . ($notifiable->name ?? 'Customer') . ',')
            ->line('Your shipment status has been updated.')
            ->line('Order: ' . ($order?->order_number ?? 'N/A'))
            ->line('From: ' . ucfirst(str_replace('_', ' ', $this->fromStatus)))
            ->line('To: ' . ucfirst(str_replace('_', ' ', $this->toStatus)))
            ->line($trackingLine)
            ->line($this->shipment->current_location ? ('Current location: ' . $this->shipment->current_location) : 'Current location will be shared when available.')
            ->action('Track Order', $order ? route('customer.orders.show', ['order' => $order->id]) : route('customer.orders'))
            ->line('We will keep notifying you until delivery is completed.');
    }
}
