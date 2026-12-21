<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealMessage extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'demand_match_id',
        'sender_id',
        'body',
        'proposed_unit_price',
        'proposed_quantity',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'proposed_unit_price' => 'integer',
            'proposed_quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<DemandMatch, $this> */
    public function demandMatch(): BelongsTo
    {
        return $this->belongsTo(DemandMatch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
