<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemandRequest extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_MATCHED = 'matched';

    public const STATUS_NEGOTIATING = 'negotiating';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    protected $fillable = [
        'buyer_id',
        'category_id',
        'commodity',
        'location',
        'surrounding_areas',
        'province',
        'target_price',
        'price_unit',
        'quantity',
        'is_bulk',
        'notes',
        'status',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'price_unit' => 'kg',
        'is_bulk' => false,
        'status' => self::STATUS_OPEN,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'surrounding_areas' => 'array',
            'target_price' => 'integer',
            'quantity' => 'integer',
            'is_bulk' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<DemandMatch, $this> */
    public function matches(): HasMany
    {
        return $this->hasMany(DemandMatch::class);
    }
}
