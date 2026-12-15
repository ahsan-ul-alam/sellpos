<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $from = Carbon::parse($request->string('from')->toString() ?: now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($request->string('to')->toString() ?: now()->toDateString())->endOfDay();

        $sales = Sale::whereBetween('sold_at', [$from, $to])->get(['id', 'subtotal', 'discount', 'tax', 'total', 'paid', 'due', 'sold_at']);
        $saleIds = $sales->pluck('id');

        $items = SaleItem::whereIn('sale_id', $saleIds)->get(['sale_id', 'product_id', 'name', 'quantity', 'cost_price', 'total']);
        $payments = Payment::whereBetween('paid_at', [$from, $to])->get(['amount', 'method', 'paid_at']);
        $expenses = Expense::whereBetween('spent_at', [$from->toDateString(), $to->toDateString()])->get(['category', 'amount', 'spent_at']);

        $revenue = (float) $sales->sum('total');
        $tax = (float) $sales->sum('tax');
        $cost = (float) $items->sum(fn (SaleItem $i) => $i->quantity * $i->cost_price);
        $grossProfit = $revenue - $tax - $cost;
        $expenseTotal = (float) $expenses->sum('amount');

        $daily = [];
        for ($day = $from->copy(); $day->lte($to); $day = $day->addDay()) {
            $key = $day->toDateString();
            $daySales = $sales->filter(fn (Sale $s) => $s->sold_at->toDateString() === $key);
            $daily[] = [
                'date' => $key,
                'count' => $daySales->count(),
                'sales' => round((float) $daySales->sum('total'), 2),
                'collected' => round((float) $payments->filter(fn (Payment $p) => $p->paid_at->toDateString() === $key)->sum('amount'), 2),
                'due' => round((float) $daySales->sum('due'), 2),
                'expenses' => round((float) $expenses->filter(fn (Expense $e) => $e->spent_at->toDateString() === $key)->sum('amount'), 2),
            ];
        }

        return Inertia::render('Reports/Index', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'summary' => [
                'count' => $sales->count(),
                'revenue' => round($revenue, 2),
                'discount' => round((float) $sales->sum('discount'), 2),
                'tax' => round($tax, 2),
                'cost' => round($cost, 2),
                'gross_profit' => round($grossProfit, 2),
                'expenses' => round($expenseTotal, 2),
                'net_profit' => round($grossProfit - $expenseTotal, 2),
                'collected' => round((float) $payments->sum('amount'), 2),
                'new_due' => round((float) $sales->sum('due'), 2),
            ],
            'daily' => array_reverse($daily),
            'topProducts' => $items->groupBy(fn (SaleItem $i) => $i->product_id ?? $i->name)
                ->map(fn ($group) => [
                    'name' => $group->first()?->name,
                    'quantity' => round((float) $group->sum('quantity'), 2),
                    'revenue' => round((float) $group->sum('total'), 2),
                    'profit' => round((float) $group->sum(fn (SaleItem $i) => $i->total - $i->quantity * $i->cost_price), 2),
                ])
                ->sortByDesc('revenue')->take(10)->values(),
            'methods' => $payments->groupBy('method')
                ->map(fn ($group, $method) => ['method' => $method, 'amount' => round((float) $group->sum('amount'), 2), 'count' => $group->count()])
                ->sortByDesc('amount')->values(),
            'expenseCategories' => $expenses->groupBy('category')
                ->map(fn ($group, $category) => ['category' => $category, 'amount' => round((float) $group->sum('amount'), 2)])
                ->sortByDesc('amount')->values(),
        ]);
    }
}
