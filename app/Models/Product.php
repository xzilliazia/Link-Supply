<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'price',
        'price_unit',
        'min_order',
        'min_order_unit',
        'stock',
        'stock_unit',
        'location',
        'province',
        'rating',
        'sold_count',
        'image',
        'description',
        'accepts_bulk',
        'bulk_min_qty',
        'is_premium',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'accepts_bulk' => false,
        'is_premium' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'min_order' => 'integer',
            'stock' => 'integer',
            'rating' => 'float',
            'accepts_bulk' => 'boolean',
            'bulk_min_qty' => 'integer',
            'is_premium' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function imageUrl(): string
    {
        $image = (string) $this->image;

        if (Str::startsWith($image, ['http://', 'https://', '/'])) {
            return $image;
        }

        return Str::startsWith($image, 'products/')
            ? Storage::disk('public')->url($image)
            : asset($image);
    }

    public function optimizedImageUrl(): string
    {
        $image = (string) $this->image;

        if (Str::startsWith($image, ['http://', 'https://'])) {
            return $this->imageUrl();
        }

        $webpImage = preg_replace('/\.(?:jpe?g|png)$/i', '.webp', $image);

        if ($webpImage === null || $webpImage === $image) {
            return $this->imageUrl();
        }

        if (Str::startsWith($image, 'products/')) {
            return Storage::disk('public')->exists($webpImage)
                ? Storage::disk('public')->url($webpImage)
                : $this->imageUrl();
        }

        $webpPath = ltrim($webpImage, '/');

        if (! is_file(public_path($webpPath))) {
            return $this->imageUrl();
        }

        return Str::startsWith($image, '/')
            ? '/'.$webpPath
            : asset($webpPath);
    }

    public function seoSlug(): string
    {
        return $this->getKey().'-'.(Str::slug($this->name) ?: 'produk');
    }
}
