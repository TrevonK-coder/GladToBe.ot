<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'description',
        'banner_path',
        'location_name',
        'address',
        'latitude',
        'longitude',
        'start_at',
        'end_at',
        'capacity',
        'artist_lineup',
        'age_restriction',
        'dress_code',
        'gallery_images',
        'status',
        'is_featured',
        'approved_by',
        'approved_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'gallery_images' => 'array',
            'is_featured' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'category_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function ticketProducts(): HasMany
    {
        return $this->hasMany(VendorProduct::class, 'event_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(TicketInstance::class);
    }
}
