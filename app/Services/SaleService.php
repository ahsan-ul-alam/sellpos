<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * Create a sale: check stock, store the items, take stock out and record payments.
     *
     * "received" is what the customer handed over now; anything above the total is change.
     * "prepaid" is money taken earlier, such as an order advance.
     *
     * @param  array{
     *     items: array<int, array{product_id: int|string, quantity: float|int|string, unit_price: float|int|string}>,
     *     customer_id?: int|string|null,
     *     discount?: float|int|string|null,
     *     received?: float|int|string|null,
     *     payment_method?: string|null,
     *     note?: string|null,
     *     order_id?: int|null,
     *     prepaid?: array{amount: float, method: string, note: string}|null,
     *     sold_at?: CarbonInterface|null,
     * }  $data
     */
    public function create(array $data, ?User $user): Sale
    {
        return DB::transaction(function () use ($data, $user): Sale {
            $lines = $this->buildLines($data['items']);

            $subtotal = round(array_sum(array_column($lines, 'total')), 2);
            $discount = min(max(round((float) ($data['discount'] ?? 0), 2), 0), $subtotal);
            $taxRate = (float) Setting::get('tax_rate');
            $tax = round(($subtotal - $discount) * $taxRate / 100, 2);
            $total = round($subtotal - $discount + $tax, 2);

            $prepaid = $data['prepaid'] ?? null;
            $prepaidAmount = $prepaid ? min(max($prepaid['amount'], 0), $total) : 0.0;
            $receivedNow = max(round((float) ($data['received'] ?? 0), 2), 0);
            $paidNow = min($receivedNow, round($total - $prepaidAmount, 2));
            $paid = round($prepaidAmount + $paidNow, 2);
            $due = round($total - $paid, 2);

            $customerId = ! empty($data['customer_id']) ? (int) $data['customer_id'] : null;

            if ($due > 0 && $customerId === null) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Choose a customer to keep the unpaid amount as due.',
                ]);
            }

            $method = $data['payment_method'] ?? 'cash';
            $soldAt = $data['sold_at'] ?? now();

            $sale = Sale::create([
                'customer_id' => $customerId,
                'order_id' => $data['order_id'] ?? null,
                'user_id' => $user?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'received' => round($prepaidAmount + $receivedNow, 2),
                'paid' => $paid,
                'due' => $due,
                'payment_method' => $method,
                'note' => $data['note'] ?? null,
                'sold_at' => $soldAt,
            ]);

            $sale->update(['invoice_no' => 'INV-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $line) {
                $sale->items()->create($line);
                Product::whereKey($line['product_id'])->decrement('stock', $line['quantity']);
            }

            if ($prepaid && $prepaidAmount > 0) {
                $this->recordPayment($sale, $prepaidAmount, $prepaid['method'], $prepaid['note'], $user, $soldAt);
            }

            if ($paidNow > 0) {
                $this->recordPayment($sale, $paidNow, $method, null, $user, $soldAt);
            }

            return $sale;
        });
    }

    /**
     * Take a payment against one sale's due.
     */
    public function addPayment(Sale $sale, float $amount, string $method, ?string $note, ?User $user): Payment
    {
        return DB::transaction(function () use ($sale, $amount, $method, $note, $user): Payment {
            $amount = min(round($amount, 2), $sale->due);

            $payment = $this->recordPayment($sale, $amount, $method, $note, $user, now());

            $sale->update([
                'paid' => round($sale->paid + $amount, 2),
                'due' => round($sale->due - $amount, 2),
            ]);

            return $payment;
        });
    }

    /**
     * Collect money from a customer and settle their oldest dues first.
     *
     * @return int Number of invoices the money was spread over.
     */
    public function collectDue(Customer $customer, float $amount, string $method, ?string $note, ?User $user): int
    {
        return DB::transaction(function () use ($customer, $amount, $method, $note, $user): int {
            $remaining = round($amount, 2);
            $count = 0;

            $sales = $customer->sales()
                ->where('due', '>', 0)
                ->orderBy('sold_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($sales as $sale) {
                if ($remaining <= 0) {
                    break;
                }

                $portion = min($remaining, $sale->due);
                $this->addPayment($sale, $portion, $method, $note ?: 'Due collection', $user);
                $remaining = round($remaining - $portion, 2);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Merge repeated products, check stock and price every line.
     *
     * @param  array<int, array{product_id: int|string, quantity: float|int|string, unit_price: float|int|string}>  $items
     * @return list<array{product_id: int, name: string, unit: string, quantity: float, unit_price: float, cost_price: float, total: float}>
     */
    private function buildLines(array $items): array
    {
        $products = Product::query()
            ->whereIn('id', array_map(fn ($item) => (int) $item['product_id'], $items))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $needed = [];
        $lines = [];

        foreach ($items as $item) {
            $product = $products->get((int) $item['product_id']);

            if (! $product) {
                throw ValidationException::withMessages(['items' => 'A product in the cart no longer exists.']);
            }

            $quantity = round((float) $item['quantity'], 2);
            $price = round((float) $item['unit_price'], 2);
            $needed[$product->id] = ($needed[$product->id] ?? 0) + $quantity;

            $lines[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'unit' => $product->unit,
                'quantity' => $quantity,
                'unit_price' => $price,
                'cost_price' => $product->cost_price,
                'total' => round($quantity * $price, 2),
            ];
        }

        foreach ($needed as $productId => $quantity) {
            /** @var Product $product */
            $product = $products->get($productId);

            if ($quantity > $product->stock) {
                throw ValidationException::withMessages([
                    'items' => "Not enough stock for {$product->name}. Available: {$product->stock} {$product->unit}.",
                ]);
            }
        }

        return $lines;
    }

    private function recordPayment(Sale $sale, float $amount, string $method, ?string $note, ?User $user, CarbonInterface $at): Payment
    {
        return $sale->payments()->create([
            'customer_id' => $sale->customer_id,
            'user_id' => $user?->id,
            'amount' => $amount,
            'method' => $method,
            'note' => $note,
            'paid_at' => $at,
        ]);
    }
}
