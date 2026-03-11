<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketInstance extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'product_id',
        'order_id',
        'user_id',
        'ticket_code',
        'qr_code',
        'status',
        'checkin_time',
        'checked_in_by',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'checkin_time' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class, 'order_id');
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(TicketAuditLog::class, 'ticket_instance_id');
    }
}
