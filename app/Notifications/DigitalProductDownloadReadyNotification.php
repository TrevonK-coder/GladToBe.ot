<?php

namespace App\Notifications;

use App\Models\VendorOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DigitalProductDownloadReadyNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly VendorOrder $order,
        private readonly string $downloadUrl,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Digital Download Ready',
            'message' => 'Your digital product for order ' . $this->order->order_number . ' is now ready for download.',
            'action_url' => $this->downloadUrl,
            'action_label' => 'Download File',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'download_expires_at' => optional($this->order->digital_download_expires_at)?->toISOString(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your digital product is ready')
            ->greeting('Hi ' . ($notifiable->name ?? 'Customer') . ',')
            ->line('Your payment for order ' . $this->order->order_number . ' was successful and your digital file is ready.')
            ->action('Download File', $this->downloadUrl)
            ->line('If your link expires, open your account downloads page to request a fresh link.');
    }
}
