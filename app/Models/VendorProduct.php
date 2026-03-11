<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'category',
        'event_id',
        'product_type',
        'price',
        'stock',
        'ticket_group_size',
        'ticket_max_per_order',
        'ticket_code_prefix',
        'image_path',
        'other_images',
        'variation_options',
        'digital_file_path',
        'digital_file_name',
        'digital_file_mime',
        'digital_file_size',
        'download_limit',
        'download_expiry_hours',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'other_images' => 'array',
            'variation_options' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }

    public function ticketInstances(): HasMany
    {
        return $this->hasMany(TicketInstance::class, 'product_id');
    }
}
