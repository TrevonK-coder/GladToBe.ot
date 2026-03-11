<?php

namespace App\Notifications;

use App\Models\VendorWithdrawalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VendorWithdrawalStatusNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly VendorWithdrawalRequest $withdrawalRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $status = ucfirst($this->withdrawalRequest->status);
        $reference = $this->withdrawalRequest->payout_reference;
        $sentAt = $this->withdrawalRequest->payout_sent_at;
        $reason = $this->withdrawalRequest->rejection_reason;

        $message = 'Your withdrawal request of Ksh ' . number_format((int) $this->withdrawalRequest->amount) . ' is now ' . strtolower($status) . '.';
        if ($reference) {
            $message .= ' Ref: ' . $reference . '.';
        }
        if ($sentAt) {
            $message .= ' Sent: ' . $sentAt->format('d M Y H:i') . '.';
        }
        if ($reason) {
            $message .= ' Reason: ' . $reason . '.';
        }

        return [
            'title' => 'Withdrawal ' . $status,
            'message' => $message,
            'action_url' => route('vendor.wallet'),
            'action_label' => 'Open Wallet',
            'withdrawal_request_id' => $this->withdrawalRequest->id,
            'status' => $this->withdrawalRequest->status,
            'payout_reference' => $reference,
            'payout_sent_at' => $sentAt?->toISOString(),
            'rejection_reason' => $reason,
        ];
    }
}
