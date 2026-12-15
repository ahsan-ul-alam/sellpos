<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private SaleService $sales) {}

    /**
     * Create or update an order with its items. Stock is not touched until the order is completed.
     *
     * @param  array{
     *     customer_id: int|string,
     *     items: array<int, array{product_id: int|string, quantity: float|int|string, unit_price: float|int|string}>,
     *     delivery_date?: string|null,
     *     discount?: float|int|string|null,
     *     advance?: float|int|string|null,
     *     advance_method?: string|null,
     *     note?: string|null,
     * }  $data
     */
    public function save(array $data, ?Order $order, ?User $user): Order
    {
        return DB::transaction(function () use ($data, $order, $user): Order {
            $products = Product::query()
                ->whereIn('id', array_map(fn ($item) => (int) $item['product_id'], $data['items']))
                ->get()
                ->keyBy('id');

            $lines = [];

            foreach ($data['items'] as $item) {
                $product = $products->get((int) $item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'A product in this order no longer exists.']);
                }

                $quantity = round((float) $item['quantity'], 2);
                $price = round((float) $item['unit_price'], 2);

                $lines[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'total' => round($quantity * $price, 2),
                ];
            }

            $subtotal = round(array_sum(array_column($lines, 'total')), 2);
            $discount = min(max(round((float) ($data['discount'] ?? 0), 2), 0), $subtotal);
            $total = round($subtotal - $discount, 2);
            $advance = min(max(round((float) ($data['advance'] ?? 0), 2), 0), $total);

            $attributes = [
                'customer_id' => (int) $data['customer_id'],
                'delivery_date' => $data['delivery_date'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'advance' => $advance,
                'advance_method' => $data['advance_method'] ?? 'cash',
                'note' => $data['note'] ?? null,
            ];

            if ($order) {
                $order->update($attributes);
                $order->items()->delete();
            } else {
                $order = Order::create([...$attributes, 'user_id' => $user?->id, 'status' => 'pending']);
                $order->update(['order_no' => 'ORD-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)]);
            }

            $order->items()->createMany($lines);

            return $order;
        });
    }

    /**
     * Deliver an order: turn it into a sale, take the stock out and count the advance as paid.
     */
    public function complete(Order $order, float $received, string $method, ?User $user): Sale
    {
        if (! $order->isOpen()) {
            throw ValidationException::withMessages(['status' => 'This order is already closed.']);
        }

        return DB::transaction(function () use ($order, $received, $method, $user): Sale {
            $items = $order->items()
                ->whereNotNull('product_id')
                ->get()
                ->map(fn ($item) => [
                    'product_id' => (int) $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ])
                ->all();

            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'This order has no products left to sell.']);
            }

            $sale = $this->sales->create([
                'items' => $items,
                'customer_id' => $order->customer_id,
                'discount' => $order->discount,
                'received' => $received,
                'payment_method' => $method,
                'note' => $order->note,
                'order_id' => $order->id,
                'prepaid' => $order->advance > 0
                    ? ['amount' => $order->advance, 'method' => $order->advance_method, 'note' => "Advance for {$order->order_no}"]
                    : null,
            ], $user);

            $order->update(['status' => 'completed', 'sale_id' => $sale->id]);

            return $sale;
        });
    }
}
