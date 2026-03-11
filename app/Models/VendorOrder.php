<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_user_id',
        'vendor_product_id',
        'order_number',
        'customer_name',
        'customer_email',
        'quantity',
        'unit_price',
        'total_amount',
        'payment_method',
        'payment_status',
        'payment_reference',
        'payment_meta',
        'selected_variations',
        'digital_download_token',
        'digital_download_expires_at',
        'digital_download_max',
        'digital_download_count',
        'digital_download_last_at',
        'digital_delivery_sent_at',
        'status',
        'stock_deducted',
        'placed_at',
        'terms_accepted_at',
        'terms_version',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'placed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'stock_deducted' => 'boolean',
            'payment_meta' => 'array',
            'selected_variations' => 'array',
            'digital_download_expires_at' => 'datetime',
            'digital_download_last_at' => 'datetime',
            'digital_delivery_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'vendor_product_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(OrderShipment::class, 'vendor_order_id');
    }

    public function ticketInstances(): HasMany
    {
        return $this->hasMany(TicketInstance::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'vendor_order_id');
    }
}
