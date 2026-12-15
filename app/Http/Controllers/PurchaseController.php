<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        return Inertia::render('Purchases/Index', [
            'purchases' => Purchase::query()
                ->withCount('items')
                ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                    ->where('supplier', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")))
                ->latest('purchased_at')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Purchases/Create', [
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'unit', 'cost_price', 'stock']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier' => ['nullable', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'purchased_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        /** @var array<int, array{product_id: int|string, quantity: float|string, unit_cost: float|string}> $items */
        $items = $data['items'];

        $purchase = DB::transaction(function () use ($data, $items, $request): Purchase {
            $purchase = Purchase::create([
                'supplier' => $data['supplier'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'purchased_at' => $data['purchased_at'],
                'note' => $data['note'] ?? null,
                'user_id' => $request->user()?->id,
            ]);

            $total = 0.0;

            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail((int) $item['product_id']);
                $quantity = round((float) $item['quantity'], 2);
                $cost = round((float) $item['unit_cost'], 2);
                $lineTotal = round($quantity * $cost, 2);

                $purchase->items()->create([
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'quantity' => $quantity,
                    'unit_cost' => $cost,
                    'total' => $lineTotal,
                ]);

                $product->update([
                    'stock' => round($product->stock + $quantity, 2),
                    'cost_price' => $cost,
                ]);

                $total += $lineTotal;
            }

            $purchase->update(['total' => round($total, 2)]);

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase saved and stock updated.');
    }

    public function show(Purchase $purchase): Response
    {
        return Inertia::render('Purchases/Show', [
            'purchase' => $purchase->load(['items', 'user:id,name']),
        ]);
    }
}
