<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'category' => $request->string('category')->toString(),
            'stock' => $request->string('stock')->toString(),
        ];

        return Inertia::render('Products/Index', [
            'products' => Product::query()
                ->with('category:id,name')
                ->when($filters['search'], fn (Builder $q, string $s) => $q->where(fn (Builder $q) => $q
                    ->where('name', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "%{$s}%")))
                ->when($filters['category'], fn (Builder $q, string $c) => $q->where('category_id', $c))
                ->when($filters['stock'] === 'low', fn (Builder $q) => $q->whereColumn('stock', '<=', 'alert_quantity'))
                ->when($filters['stock'] === 'out', fn (Builder $q) => $q->where('stock', '<=', 0))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'filters' => $filters,
            'summary' => [
                'count' => Product::count(),
                'stock_value' => round((float) Product::query()->toBase()->selectRaw('coalesce(sum(stock * cost_price),0) as v')->value('v'), 2),
                'low' => Product::lowStock()->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->attributes($request, null));

        return back()->with('success', "Product {$product->name} added.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->attributes($request, $product));

        return back()->with('success', 'Product updated.');
    }

    /**
     * Set or replace just the photo, from the product list.
     */
    public function photo(Request $request, Product $product): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'max:4096']]);

        $this->deleteImage($product);
        $product->update(['image' => $request->file('photo')?->store('products', 'public')]);

        return back()->with('success', "Photo saved for {$product->name}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->deleteImage($product);
        $product->delete();

        return back()->with('success', 'Product deleted. Past invoices keep its name.');
    }

    /**
     * Validated fields, with the photo stored, replaced or removed as asked.
     *
     * @return array<string, mixed>
     */
    private function attributes(Request $request, ?Product $product): array
    {
        $data = $request->validate($this->rules($product));
        unset($data['photo'], $data['remove_photo']);

        if ($request->hasFile('photo')) {
            if ($product) {
                $this->deleteImage($product);
            }

            $data['image'] = $request->file('photo')?->store('products', 'public');
        } elseif ($product && $request->boolean('remove_photo')) {
            $this->deleteImage($product);
            $data['image'] = null;
        }

        return $data;
    }

    private function deleteImage(Product $product): void
    {
        $path = $product->getAttributes()['image'] ?? null;

        if (is_string($path) && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?Product $product): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product?->id)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:20'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'numeric'],
            'alert_quantity' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'remove_photo' => ['boolean'],
        ];
    }
}
