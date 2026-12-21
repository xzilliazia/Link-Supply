<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'location',
    'province',
    'instant_pay_enabled',
    'instant_pay_frequency',
    'instant_pay_time',
    'instant_pay_method',
    'instant_pay_day_of_week',
    'instant_pay_date',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_BUYER = 'buyer';

    public const ROLE_SELLER = 'seller';

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_admin' => false,
        'role' => self::ROLE_BUYER,
        'is_premium_supplier' => false,
        'escrow_balance' => 0,
        'instant_pay_enabled' => false,
        'instant_pay_frequency' => 'daily',
        'instant_pay_time' => '05:00',
        'instant_pay_method' => 'gopay',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_premium_supplier' => 'boolean',
            'escrow_balance' => 'integer',
            'instant_pay_enabled' => 'boolean',
            'instant_pay_day_of_week' => 'integer',
            'instant_pay_date' => 'date',
        ];
    }

    public function isSeller(): bool
    {
        return $this->role === self::ROLE_SELLER;
    }

    public function isBuyer(): bool
    {
        return $this->role === self::ROLE_BUYER;
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<DemandRequest, $this> */
    public function demandRequests(): HasMany
    {
        return $this->hasMany(DemandRequest::class, 'buyer_id');
    }

    /** @return HasMany<DemandMatch, $this> */
    public function sellerMatches(): HasMany
    {
        return $this->hasMany(DemandMatch::class, 'seller_id');
    }

    /** @return HasMany<SenggolNotification, $this> */
    public function senggolNotifications(): HasMany
    {
        return $this->hasMany(SenggolNotification::class);
    }

    /** @return HasMany<BuyerSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(BuyerSubscription::class);
    }

    /** @return HasOne<BuyerSubscription, $this> */
    public function activeSubscription(): HasOne
    {
        return $this->hasOne(BuyerSubscription::class)
            ->where('status', BuyerSubscription::STATUS_ACTIVE)
            ->where('expires_at', '>', now())
            ->latestOfMany('expires_at');
    }

    public function hasActiveSubscription(): bool
    {
        if (! $this->isBuyer()) {
            return false;
        }

        if ($this->relationLoaded('activeSubscription')) {
            return $this->activeSubscription !== null;
        }

        return $this->activeSubscription()->exists();
    }

    /** @return HasMany<InstantPaySchedule, $this> */
    public function buyerInstantPaySchedules(): HasMany
    {
        return $this->hasMany(InstantPaySchedule::class, 'buyer_id');
    }

    /** @return HasMany<InstantPaySchedule, $this> */
    public function sellerInstantPaySchedules(): HasMany
    {
        return $this->hasMany(InstantPaySchedule::class, 'seller_id');
    }
}
