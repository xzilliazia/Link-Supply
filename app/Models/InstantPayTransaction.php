<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstantPayTransaction extends Model
{
    use HasFactory;

    public const ESCROW_PENDING = 'pending_payment';

    public const ESCROW_HELD = 'held_in_supplylink';

    public const ESCROW_RELEASED = 'delivered_released';

    public const ESCROW_REFUNDED = 'refunded';

    /** @var list<string> */
    protected $fillable = [
        'instant_pay_schedule_id',
        'buyer_id',
        'seller_id',
        'order_id',
        'reference_code',
        'amount',
        'platform_fee_rate',
        'platform_fee',
        'seller_payout',
        'payment_method',
        'escrow_status',
        'paid_at',
        'confirmed_delivered_at',
        'released_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'platform_fee_rate' => 'float',
            'platform_fee' => 'integer',
            'seller_payout' => 'integer',
            'paid_at' => 'datetime',
            'confirmed_delivered_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<InstantPaySchedule, $this> */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(InstantPaySchedule::class, 'instant_pay_schedule_id');
    }

    /** @return BelongsTo<User, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function generateReferenceCode(): string
    {
        return 'IP-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }
}
