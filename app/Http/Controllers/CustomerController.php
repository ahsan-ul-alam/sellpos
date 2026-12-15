<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Services\SaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        return Inertia::render('Customers/Index', [
            'customers' => Customer::query()
                ->withCount('sales')
                ->withSum('sales as total_spent', 'total')
                ->withSum('sales as due', 'due')
                ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function show(Customer $customer): Response
    {
        $sales = $customer->sales()->latest('sold_at')->latest('id')
            ->get(['id', 'invoice_no', 'customer_id', 'total', 'paid', 'due', 'sold_at']);

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'sales' => $sales,
            'payments' => $customer->payments()->with('sale:id,invoice_no')
                ->latest('paid_at')->latest('id')->limit(100)->get(),
            'orders' => $customer->orders()->latest()->limit(20)
                ->get(['id', 'order_no', 'customer_id', 'status', 'total', 'delivery_date', 'created_at']),
            'summary' => [
                'total' => round((float) $sales->sum('total'), 2),
                'paid' => round((float) $sales->sum('paid'), 2),
                'due' => round((float) $sales->sum('due'), 2),
                'count' => $sales->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($request->validate($this->rules()));

        return back()
            ->with('success', "Customer {$customer->name} added.")
            ->with('customer_id', $customer->id);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validate($this->rules()));

        return back()->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists() || $customer->orders()->exists()) {
            return back()->with('error', 'This customer has sales or orders and cannot be deleted.');
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }

    public function collect(Request $request, Customer $customer, SaleService $sales): RedirectResponse
    {
        $due = round((float) $customer->sales()->sum('due'), 2);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.$due],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['amount.max' => 'The amount cannot be more than the total due of '.$due.'.']);

        $count = $sales->collectDue($customer, (float) $data['amount'], (string) $data['method'], $data['note'] ?? null, $request->user());

        return back()->with('success', "Collected {$data['amount']} across {$count} invoice(s).");
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
