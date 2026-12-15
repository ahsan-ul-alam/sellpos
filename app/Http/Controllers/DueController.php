<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DueController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $customers = Customer::query()
            ->whereHas('sales', fn (Builder $q) => $q->where('due', '>', 0))
            ->withSum('sales as due', 'due')
            ->withCount(['sales as due_invoices' => fn (Builder $q) => $q->where('due', '>', 0)])
            ->withMin(['sales as oldest_due_at' => fn (Builder $q) => $q->where('due', '>', 0)], 'sold_at')
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->orderByDesc('due')
            ->get();

        return Inertia::render('Dues/Index', [
            'customers' => $customers,
            'filters' => ['search' => $search],
            'summary' => [
                'total' => round((float) Sale::sum('due'), 2),
                'customers' => Sale::where('due', '>', 0)->distinct()->count('customer_id'),
                'invoices' => Sale::where('due', '>', 0)->count(),
            ],
        ]);
    }
}
