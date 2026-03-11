<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderShipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_user_id',
        'vendor_order_id',
        'pickup_location_id',
        'uses_custom_pickup',
        'pickup_name',
        'pickup_phone',
        'pickup_address_line_1',
        'pickup_address_line_2',
        'pickup_city',
        'pickup_state',
        'pickup_country',
        'pickup_latitude',
        'pickup_longitude',
        'pickup_instructions',
        'delivery_name',
        'delivery_phone',
        'delivery_address_line_1',
        'delivery_address_line_2',
        'delivery_city',
        'delivery_state',
        'delivery_country',
        'courier_name',
        'courier_phone',
        'tracking_number',
        'status',
        'current_location',
        'notes',
        'status_timeline',
        'estimated_delivery_at',
        'dispatched_at',
        'delivered_at',
        'last_customer_notified_at',
        'last_customer_notified_status',
    ];

    protected function casts(): array
    {
        return [
            'uses_custom_pickup' => 'boolean',
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
            'status_timeline' => 'array',
            'estimated_delivery_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_customer_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class, 'vendor_order_id');
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(PickupLocation::class);
    }
}
