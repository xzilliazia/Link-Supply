<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SenggolNotification extends Model
{
    use HasFactory;

    public const TYPE_SENGGOL_MATCH = 'senggol_match';

    public const TYPE_OFFER_ACCEPTED = 'offer_accepted';

    public const TYPE_BUYER_SELECTED = 'buyer_selected';

    public const TYPE_DEAL_AGREED = 'deal_agreed';

    public const TYPE_INSTANTPAY_ESCROW = 'instantpay_escrow';

    public const TYPE_INSTANTPAY_RELEASED = 'instantpay_released';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'data',
        'read_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
