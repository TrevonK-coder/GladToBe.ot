<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorWithdrawalRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'payout_method',
        'payout_phone',
        'status',
        'payout_reference',
        'payout_sent_at',
        'mpesa_originator_conversation_id',
        'mpesa_conversation_id',
        'mpesa_result_code',
        'mpesa_result_desc',
        'rejection_reason',
        'status_timeline',
        'note',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
            'payout_sent_at' => 'datetime',
            'mpesa_result_code' => 'integer',
            'status_timeline' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
