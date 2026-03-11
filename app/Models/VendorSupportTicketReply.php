<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorSupportTicketReply extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_support_ticket_id',
        'sender_user_id',
        'message',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(VendorSupportTicket::class, 'vendor_support_ticket_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
