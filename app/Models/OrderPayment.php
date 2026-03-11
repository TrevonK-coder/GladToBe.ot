<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_order_id',
        'method',
        'reference',
        'till_number',
        'name',
        'date',
        'status',
        'reason',
        'amount',
        'checkout_request_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function order()
    {
        return $this->belongsTo(VendorOrder::class, 'vendor_order_id');
    }
}
