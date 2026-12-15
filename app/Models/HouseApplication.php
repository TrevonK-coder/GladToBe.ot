<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HouseApplication extends Model
{
    public const STATUSES = ['new', 'contacted', 'accepted', 'declined'];

    protected $fillable = [
        'brand_name',
        'contact_name',
        'email',
        'socials',
        'makes',
        'region',
        'status',
        'user_id',
    ];
}
