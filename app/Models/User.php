<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
        public const WALLET_HOLD_DAYS = 7;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address_line_1',
        'address_line_2',
        'city',
        'postal_code',
        'country',
        'terms_accepted_at',
        'terms_version',
        'role',
        'is_active',
        'vendor_store_name',
        'vendor_username',
        'vendor_shop_location',
        'vendor_shop_latitude',
        'vendor_shop_longitude',
        'vendor_profile_image',
        'vendor_cover_image',
        'vendor_tagline',
        'vendor_bio',
        'vendor_instagram',
        'vendor_whatsapp',
        'vendor_website',
        'vendor_payout_method',
        'vendor_payout_phone',
        'can_manage_commission',
        'can_approve_vendors',
        'vendor_approved_at',
        'last_login_at',
        'last_login_ip',
        'last_login_user_agent',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'can_manage_commission' => 'boolean',
            'can_approve_vendors' => 'boolean',
            'is_active' => 'boolean',
            'vendor_approved_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'vendor_shop_latitude' => 'float',
            'vendor_shop_longitude' => 'float',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isVendor(): bool
    {
        return $this->role === 'vendor';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function canManageCommission(): bool
    {
        return $this->isSuperAdmin() || ($this->isAdmin() && $this->can_manage_commission);
    }

    public function canApproveVendors(): bool
    {
        return $this->isSuperAdmin() || ($this->isAdmin() && $this->can_approve_vendors);
    }

    public function isVendorApproved(): bool
    {
        return $this->isVendor() && ! is_null($this->vendor_approved_at);
    }

    public function vendorProducts(): HasMany
    {
        return $this->hasMany(VendorProduct::class);
    }

    public function vendorOrders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }

    public function customerOrders(): HasMany
    {
        return $this->hasMany(VendorOrder::class, 'customer_user_id');
    }

    public function customerAddresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(UserCartItem::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(UserWishlistItem::class);
    }

    public function vendorProfileSlug(): string
    {
        return Str::slug($this->vendor_store_name ?: $this->name);
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(VendorWithdrawalRequest::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(VendorSupportTicket::class, 'vendor_user_id');
    }

    public function shippingProfile(): HasOne
    {
        return $this->hasOne(VendorShippingProfile::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(OrderShipment::class);
    }

    public function customerShipments(): HasMany
    {
        return $this->hasMany(OrderShipment::class, 'customer_user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(VendorActivityLog::class, 'vendor_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function ticketInstances(): HasMany
    {
        return $this->hasMany(TicketInstance::class);
    }

    public function totalEarnings(): int
    {
        return (int) $this->vendorOrders()
            ->where('status', 'completed')
            ->sum('total_amount');
    }

    public function walletOnHoldAmount(): int
    {
        return (int) $this->vendorOrders()
            ->where('status', 'completed')
            ->where('placed_at', '>', now()->subDays(self::WALLET_HOLD_DAYS))
            ->sum('total_amount');
    }

    public function totalWithdrawnOrPending(): int
    {
        return (int) $this->withdrawalRequests()
            ->whereIn('status', ['pending', 'processing', 'approved'])
            ->sum('amount');
    }

    public function availableWalletBalance(): int
    {
        $maturedCompletedRevenue = (int) $this->vendorOrders()
            ->where('status', 'completed')
            ->where('placed_at', '<=', now()->subDays(self::WALLET_HOLD_DAYS))
            ->sum('total_amount');

        return max(0, $maturedCompletedRevenue - $this->totalWithdrawnOrPending());
    }
}
