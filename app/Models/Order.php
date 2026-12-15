<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_no', 'customer_id', 'user_id', 'status', 'delivery_date', 'subtotal',
    'discount', 'total', 'advance', 'advance_method', 'note', 'sale_id',
])]
class Order extends Model
{
    /** Statuses a cashier can move an order between by hand. */
    public const STATUSES = ['pending', 'confirmed', 'ready', 'cancelled'];

    /** Statuses after which an order can no longer change. */
    public const CLOSED = ['completed', 'cancelled'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'discount' => 'float',
            'total' => 'float',
            'advance' => 'float',
            'delivery_date' => 'date:Y-m-d',
        ];
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, self::CLOSED, true);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
