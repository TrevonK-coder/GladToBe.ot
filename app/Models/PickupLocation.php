<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PickupLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_phone',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'country',
        'latitude',
        'longitude',
        'instructions',
        'is_active',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function vendorShippingProfiles(): HasMany
    {
        return $this->hasMany(VendorShippingProfile::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(OrderShipment::class);
    }

    public function vendorShippingProfileSelections(): BelongsToMany
    {
        return $this->belongsToMany(
            VendorShippingProfile::class,
            'vendor_shipping_profile_pickup_location',
            'pickup_location_id',
            'vendor_shipping_profile_id'
        )->withTimestamps();
    }
}
