<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;

/**
 * Sample products, customers, sales, dues and an open order so every screen has data to show.
 */
class DemoStoreSeeder extends Seeder
{
    public function run(SaleService $sales, OrderService $orders): void
    {
        if (Product::exists()) {
            return;
        }

        Setting::put([
            'store_name' => 'SellPOS Super Shop',
            'store_address' => 'House 12, Road 5, Dhanmondi, Dhaka',
            'store_phone' => '01700-000000',
        ]);

        $catalog = [
            'Grocery' => [
                ['Miniket Rice 5kg', 'GR-001', 'pcs', 380, 420, 40],
                ['Soybean Oil 1L', 'GR-002', 'pcs', 165, 185, 60],
                ['Red Lentil (Masoor) 1kg', 'GR-003', 'kg', 105, 125, 35],
                ['Sugar 1kg', 'GR-004', 'kg', 120, 135, 4],
                ['Atta 2kg', 'GR-005', 'pcs', 115, 130, 25],
            ],
            'Beverages' => [
                ['Mineral Water 1.5L', 'BV-001', 'pcs', 20, 30, 80],
                ['Tea Leaves 400g', 'BV-002', 'pcs', 190, 220, 18],
                ['Instant Coffee 50g', 'BV-003', 'pcs', 240, 280, 3],
                ['Mango Juice 1L', 'BV-004', 'pcs', 95, 120, 30],
            ],
            'Snacks' => [
                ['Potato Chips', 'SN-001', 'pcs', 18, 25, 100],
                ['Biscuits Family Pack', 'SN-002', 'pcs', 55, 70, 45],
                ['Chanachur 300g', 'SN-003', 'pcs', 60, 80, 22],
            ],
            'Personal Care' => [
                ['Bath Soap', 'PC-001', 'pcs', 45, 60, 50],
                ['Shampoo 180ml', 'PC-002', 'pcs', 210, 250, 15],
                ['Toothpaste 200g', 'PC-003', 'pcs', 120, 145, 2],
            ],
            'Household' => [
                ['Detergent Powder 1kg', 'HH-001', 'pcs', 140, 165, 28],
                ['Dishwashing Liquid 500ml', 'HH-002', 'pcs', 95, 115, 20],
            ],
        ];

        foreach ($catalog as $categoryName => $items) {
            $category = Category::create(['name' => $categoryName]);

            foreach ($items as [$name, $sku, $unit, $cost, $price, $stock]) {
                Product::create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'sku' => $sku,
                    'unit' => $unit,
                    'cost_price' => $cost,
                    'sell_price' => $price,
                    'stock' => $stock + 30,
                    'alert_quantity' => 5,
                ]);
            }
        }

        $customers = collect([
            ['Rahim Uddin', '01711-111111', 'Dhanmondi 27'],
            ['Karima Begum', '01822-222222', 'Kalabagan'],
            ['Jamal Hossain', '01933-333333', 'Lalmatia'],
            ['Nusrat Jahan', '01644-444444', 'Mohammadpur'],
        ])->map(fn ($c) => Customer::create(['name' => $c[0], 'phone' => $c[1], 'address' => $c[2]]));

        $user = User::first();
        $products = Product::all();

        // Two weeks of sales; some on credit so the due screens have entries.
        for ($day = 13; $day >= 0; $day--) {
            $perDay = $day === 0 ? 3 : random_int(2, 5);

            for ($n = 0; $n < $perDay; $n++) {
                $picked = $products->random(random_int(1, 4));
                $items = $picked->map(fn (Product $p) => [
                    'product_id' => $p->id,
                    'quantity' => random_int(1, 3),
                    'unit_price' => $p->sell_price,
                ])->values()->all();

                $total = collect($items)->sum(fn ($i) => $i['quantity'] * $i['unit_price']);
                $onCredit = random_int(1, 5) === 1;
                $customer = $onCredit || random_int(0, 1) ? $customers->random() : null;

                $sales->create([
                    'items' => $items,
                    'customer_id' => $customer?->id,
                    'received' => $onCredit ? round($total * 0.4) : $total,
                    'payment_method' => ['cash', 'cash', 'mobile', 'card'][random_int(0, 3)],
                    'sold_at' => now()->subDays($day)->setTime(random_int(9, 20), random_int(0, 59)),
                ], $user);

                $products = Product::all();
            }
        }

        // Guarantee at least one clear due for the demo.
        $sales->create([
            'items' => [['product_id' => $products[0]->id, 'quantity' => 2, 'unit_price' => $products[0]->sell_price]],
            'customer_id' => $customers[1]->id,
            'received' => 200,
            'payment_method' => 'cash',
            'sold_at' => now()->subDays(3),
        ], $user);

        $orders->save([
            'customer_id' => $customers[2]->id,
            'items' => [
                ['product_id' => $products[0]->id, 'quantity' => 3, 'unit_price' => $products[0]->sell_price],
                ['product_id' => $products[1]->id, 'quantity' => 5, 'unit_price' => $products[1]->sell_price],
            ],
            'delivery_date' => now()->addDays(2)->toDateString(),
            'advance' => 500,
            'advance_method' => 'mobile',
            'note' => 'Deliver to home after 5 PM.',
        ], null, $user);

        foreach ([['Rent', 15000, 12], ['Utilities', 2400, 8], ['Transport', 650, 2], ['Supplies', 900, 0]] as [$category, $amount, $daysAgo]) {
            Expense::create([
                'category' => $category,
                'amount' => $amount,
                'spent_at' => now()->subDays($daysAgo)->toDateString(),
                'user_id' => $user?->id,
            ]);
        }
    }
}
