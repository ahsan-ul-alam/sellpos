<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Pos/Index', [
            'products' => Product::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'category_id', 'name', 'sku', 'image', 'unit', 'sell_price', 'stock', 'alert_quantity']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request, SaleService $sales): RedirectResponse
    {
        $data = $request->validate([
            ...self::itemRules(),
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'received' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var array{items: array<int, array{product_id: int, quantity: float, unit_price: float}>, customer_id?: int|null, discount?: float|null, received?: float|null, payment_method: string, note?: string|null} $data */
        $sale = $sales->create($data, $request->user());

        return redirect()->route('sales.show', $sale)
            ->with('success', "Sale {$sale->invoice_no} completed.");
    }

    /**
     * Validation rules for a list of cart lines.
     *
     * @return array<string, list<string>>
     */
    public static function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
