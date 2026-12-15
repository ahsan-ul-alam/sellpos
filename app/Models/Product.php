<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'name', 'sku', 'image', 'unit', 'cost_price', 'sell_price', 'stock', 'alert_quantity', 'is_active'])]
class Product extends Model
{
    /** @var list<string> */
    protected $appends = ['image_url'];

    /** @var list<string> */
    protected $hidden = ['image'];

    /**
     * Public URL of the product photo, or null.
     *
     * @return Attribute<non-falsy-string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $path = $this->attributes['image'] ?? null;

            // Relative, so photos load on whatever address the till is opened from.
            return $path ? '/storage/'.ltrim($path, '/') : null;
        });
    }

    protected function casts(): array
    {
        return [
            'cost_price' => 'float',
            'sell_price' => 'float',
            'stock' => 'float',
            'alert_quantity' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Products at or below their stock alert level.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'alert_quantity');
    }
}
