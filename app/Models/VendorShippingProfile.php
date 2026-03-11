<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class VendorShippingProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'pickup_location_id',
        'use_custom_pickup',
        'custom_pickup_name',
        'custom_contact_phone',
        'custom_address_line_1',
        'custom_address_line_2',
        'custom_city',
        'custom_state',
        'custom_country',
        'custom_latitude',
        'custom_longitude',
        'custom_instructions',
    ];

    protected function casts(): array
    {
        return [
            'use_custom_pickup' => 'boolean',
            'custom_latitude' => 'float',
            'custom_longitude' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(PickupLocation::class);
    }

    public function selectedPickupLocations(): BelongsToMany
    {
        return $this->belongsToMany(
            PickupLocation::class,
            'vendor_shipping_profile_pickup_location',
            'vendor_shipping_profile_id',
            'pickup_location_id'
        )->withTimestamps();
    }
}
