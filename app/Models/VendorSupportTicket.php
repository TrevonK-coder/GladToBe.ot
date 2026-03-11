<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorSupportTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_user_id',
        'actor_user_id',
        'source',
        'entity_id',
        'subject',
        'message',
        'status',
        'last_customer_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'last_customer_seen_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_user_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function replies()
    {
        return $this->hasMany(VendorSupportTicketReply::class, 'vendor_support_ticket_id')->latest('id');
    }
}
