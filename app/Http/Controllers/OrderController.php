<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $counts = Order::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Orders/Index', [
            'orders' => Order::query()
                ->with('customer:id,name,phone')
                ->withCount('items')
                ->when($filters['search'], function (Builder $q, string $search) {
                    $q->where(function (Builder $q) use ($search) {
                        $q->where('order_no', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn (Builder $c) => $c
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%"));
                    });
                })
                ->when($filters['status'], fn (Builder $q, string $status) => $q->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => $filters,
            'counts' => $counts,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Orders/Form', $this->formData(null));
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        /** @var array{customer_id: int, items: array<int, array{product_id: int, quantity: float, unit_price: float}>, delivery_date?: string|null, discount?: float|null, advance?: float|null, advance_method?: string|null, note?: string|null} $data */
        $data = $request->validate($this->rules());

        $order = $orders->save($data, null, $request->user());

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->order_no} created.");
    }

    public function show(Order $order): Response
    {
        $order->load(['customer', 'items', 'user:id,name', 'sale:id,invoice_no']);

        return Inertia::render('Orders/Show', ['order' => $order]);
    }

    public function edit(Order $order): Response|RedirectResponse
    {
        if (! $order->isOpen()) {
            return redirect()->route('orders.show', $order)->with('error', 'Closed orders cannot be edited.');
        }

        return Inertia::render('Orders/Form', $this->formData($order->load('items')));
    }

    public function update(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        if (! $order->isOpen()) {
            return back()->with('error', 'Closed orders cannot be edited.');
        }

        /** @var array{customer_id: int, items: array<int, array{product_id: int, quantity: float, unit_price: float}>, delivery_date?: string|null, discount?: float|null, advance?: float|null, advance_method?: string|null, note?: string|null} $data */
        $data = $request->validate($this->rules());

        $orders->save($data, $order, $request->user());

        return redirect()->route('orders.show', $order)->with('success', 'Order updated.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        if (! $order->isOpen()) {
            return back()->with('error', 'This order is already closed.');
        }

        $order->update(['status' => $data['status']]);

        return back()->with('success', 'Order marked as '.$data['status'].'.');
    }

    public function complete(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'received' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', Rule::in(Payment::METHODS)],
        ]);

        $sale = $orders->complete($order, (float) ($data['received'] ?? 0), (string) $data['method'], $request->user());

        return redirect()->route('sales.show', $sale)
            ->with('success', "Order {$order->order_no} delivered as sale {$sale->invoice_no}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Order $order): array
    {
        return [
            'order' => $order,
            'products' => Product::where('is_active', true)->orderBy('name')
                ->get(['id', 'name', 'sku', 'unit', 'sell_price', 'stock']),
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            ...PosController::itemRules(),
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'delivery_date' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'advance' => ['nullable', 'numeric', 'min:0'],
            'advance_method' => ['required', Rule::in(Payment::METHODS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
