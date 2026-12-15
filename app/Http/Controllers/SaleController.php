<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
        ];

        $query = Sale::query()
            ->with('customer:id,name,phone')
            ->when($filters['search'], function (Builder $q, string $search) {
                $q->where(function (Builder $q) use ($search) {
                    $q->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $c) => $c
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] === 'paid', fn (Builder $q) => $q->where('due', '<=', 0))
            ->when($filters['status'] === 'due', fn (Builder $q) => $q->where('due', '>', 0))
            ->when($filters['from'], fn (Builder $q, string $from) => $q->where('sold_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'], fn (Builder $q, string $to) => $q->where('sold_at', '<=', $to.' 23:59:59'));

        $totals = (clone $query)->toBase()
            ->selectRaw('count(*) as count, coalesce(sum(total),0) as total, coalesce(sum(paid),0) as paid, coalesce(sum(due),0) as due')
            ->first();

        return Inertia::render('Sales/Index', [
            'sales' => $query->latest('sold_at')->latest('id')->paginate(20)->withQueryString(),
            'filters' => $filters,
            'totals' => [
                'count' => (int) ($totals->count ?? 0),
                'total' => round((float) ($totals->total ?? 0), 2),
                'paid' => round((float) ($totals->paid ?? 0), 2),
                'due' => round((float) ($totals->due ?? 0), 2),
            ],
        ]);
    }

    public function show(Sale $sale): Response
    {
        $sale->load(['customer', 'user:id,name', 'items', 'order:id,order_no', 'payments' => fn ($q) => $q->orderBy('paid_at')]);

        return Inertia::render('Sales/Show', [
            'sale' => $sale,
        ]);
    }

    public function addPayment(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.$sale->due],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $sales->addPayment($sale, (float) $data['amount'], (string) $data['method'], $data['note'] ?? null, $request->user());

        return back()->with('success', 'Payment recorded.');
    }
}
