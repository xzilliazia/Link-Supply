<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemandMatch extends Model
{
    use HasFactory;

    public const SOURCE_SMART_MATCH = 'smart_match';

    public const SOURCE_MANUAL_BROWSE = 'manual_browse';

    public const SOURCE_RECOMMENDED = 'recommended';

    public const STATUS_NOTIFIED = 'notified';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_SELECTED = 'selected';

    public const STATUS_AGREED = 'agreed';

    public const STATUS_CLOSED = 'closed';

    /** @var list<string> */
    protected $fillable = [
        'demand_request_id',
        'seller_id',
        'product_id',
        'source',
        'matched_criteria_count',
        'matched_criteria',
        'status',
        'agreed_unit_price',
        'discount_amount',
        'agreed_quantity',
        'logistics_partner_id',
        'shipping_notes',
        'buyer_confirmed_at',
        'seller_confirmed_at',
        'order_id',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'discount_amount' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'matched_criteria_count' => 'integer',
            'matched_criteria' => 'array',
            'agreed_unit_price' => 'integer',
            'discount_amount' => 'integer',
            'agreed_quantity' => 'integer',
            'buyer_confirmed_at' => 'datetime',
            'seller_confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<DemandRequest, $this> */
    public function demandRequest(): BelongsTo
    {
        return $this->belongsTo(DemandRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<LogisticsPartner, $this> */
    public function logisticsPartner(): BelongsTo
    {
        return $this->belongsTo(LogisticsPartner::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<DealMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(DealMessage::class);
    }

    public function effectiveUnitPrice(): int
    {
        $basePrice = $this->agreed_unit_price
            ?? $this->product?->price
            ?? $this->demandRequest->target_price;

        return max(1, $basePrice - $this->discount_amount);
    }

    public function effectiveQuantity(): int
    {
        return $this->agreed_quantity ?? $this->demandRequest->quantity;
    }

    public function isParticipant(User $user): bool
    {
        return $this->seller_id === $user->id
            || $this->demandRequest->buyer_id === $user->id;
    }
}
