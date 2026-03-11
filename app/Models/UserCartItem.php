<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'slug',
        'variation_hash',
        'selected_variations',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'selected_variations' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
