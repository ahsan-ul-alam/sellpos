<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $today = now()->startOfDay();
        $weekStart = now()->subDays(6)->startOfDay();

        $todaySales = Sale::where('sold_at', '>=', $today);

        $weekSales = Sale::where('sold_at', '>=', $weekStart)->get(['total', 'sold_at']);
        $week = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $week[] = [
                'label' => $day->format('D'),
                'date' => $day->format('d M'),
                'total' => round($weekSales
                    ->filter(fn (Sale $sale) => $sale->sold_at->isSameDay($day))
                    ->sum('total'), 2),
            ];
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'today_sales' => round((float) (clone $todaySales)->sum('total'), 2),
                'today_count' => (clone $todaySales)->count(),
                'today_collected' => round((float) Payment::where('paid_at', '>=', $today)->sum('amount'), 2),
                'month_sales' => round((float) Sale::where('sold_at', '>=', now()->startOfMonth())->sum('total'), 2),
                'total_due' => round((float) Sale::sum('due'), 2),
                'due_customers' => Sale::where('due', '>', 0)->distinct()->count('customer_id'),
                'open_orders' => Order::whereNotIn('status', Order::CLOSED)->count(),
                'low_stock' => Product::lowStock()->where('is_active', true)->count(),
            ],
            'week' => $week,
            'recentSales' => Sale::with('customer:id,name')
                ->latest('sold_at')
                ->latest('id')
                ->limit(8)
                ->get(['id', 'invoice_no', 'customer_id', 'total', 'paid', 'due', 'sold_at']),
            'lowStock' => Product::lowStock()
                ->where('is_active', true)
                ->orderBy('stock')
                ->limit(6)
                ->get(['id', 'name', 'image', 'stock', 'unit', 'alert_quantity']),
            'upcomingOrders' => Order::with('customer:id,name')
                ->whereNotIn('status', Order::CLOSED)
                ->orderByRaw('delivery_date is null')
                ->orderBy('delivery_date')
                ->limit(6)
                ->get(['id', 'order_no', 'customer_id', 'status', 'delivery_date', 'total']),
        ]);
    }
}
