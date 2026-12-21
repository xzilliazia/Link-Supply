<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogisticsPartner extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'code',
        'is_sponsored',
        'is_default',
        'fee_discount_percent',
        'base_shipping_cost',
        'estimated_days',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_sponsored' => 'boolean',
            'is_default' => 'boolean',
            'fee_discount_percent' => 'float',
            'base_shipping_cost' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function defaultPartner(): ?self
    {
        return self::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderByDesc('is_sponsored')
            ->first();
    }
}
