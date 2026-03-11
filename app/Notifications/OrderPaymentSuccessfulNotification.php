<?php

namespace App\Notifications;

use App\Models\VendorOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderPaymentSuccessfulNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly VendorOrder $order,
        private readonly string $audience = 'customer',
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $target = match ($this->audience) {
            'vendor' => [
                'action_url' => route('vendor.orders'),
                'action_label' => 'View Orders',
                'title' => 'Payment Received',
                'message' => 'Order ' . $this->order->order_number . ' has been paid via M-Pesa (Ksh ' . number_format((int) $this->order->total_amount) . ').',
            ],
            'admin' => [
                'action_url' => route('admin.payment-transactions.index'),
                'action_label' => 'View Payments',
                'title' => 'M-Pesa Payment Success',
                'message' => 'Order ' . $this->order->order_number . ' payment completed successfully.',
            ],
            'superadmin' => [
                'action_url' => route('superadmin.payment-transactions.index'),
                'action_label' => 'View Payments',
                'title' => 'M-Pesa Payment Success',
                'message' => 'Order ' . $this->order->order_number . ' payment completed successfully.',
            ],
            default => [
                'action_url' => route('customer.orders.show', ['order' => $this->order->id]),
                'action_label' => 'View Order',
                'title' => 'Payment Successful',
                'message' => 'Your payment for order ' . $this->order->order_number . ' was successful.',
            ],
        };

        return [
            'title' => $target['title'],
            'message' => $target['message'],
            'action_url' => $target['action_url'],
            'action_label' => $target['action_label'],
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'payment_method' => (string) $this->order->payment_method,
            'payment_status' => (string) $this->order->payment_status,
            'payment_reference' => (string) ($this->order->payment_reference ?? ''),
            'audience' => $this->audience,
        ];
    }
}
