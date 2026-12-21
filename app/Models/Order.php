<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'seller_id',
        'logistics_partner_id',
        'order_number',
        'status',
        'shipping_status',
        'shipping_position',
        'recipient_name',
        'recipient_phone',
        'shipping_street',
        'shipping_city',
        'shipping_province',
        'shipping_postal_code',
        'payment_method',
        'subtotal',
        'platform_fee_rate',
        'platform_fee',
        'shipping_cost',
        'total',
        'escrow_status',
        'notes',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'platform_fee_rate' => 0,
        'platform_fee' => 0,
        'shipping_cost' => 0,
        'shipping_status' => 'processing',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'platform_fee_rate' => 'float',
            'platform_fee' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** @return BelongsTo<LogisticsPartner, $this> */
    public function logisticsPartner(): BelongsTo
    {
        return $this->belongsTo(LogisticsPartner::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<InstantPayTransaction, $this> */
    public function instantPayTransactions(): HasMany
    {
        return $this->hasMany(InstantPayTransaction::class);
    }

    /**
     * Generate a unique order number.
     */
    public static function generateOrderNumber(): string
    {
        return 'LS-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }
}
