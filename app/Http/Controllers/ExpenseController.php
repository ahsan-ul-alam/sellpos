<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'from' => $request->string('from')->toString() ?: now()->startOfMonth()->toDateString(),
            'to' => $request->string('to')->toString() ?: now()->toDateString(),
            'category' => $request->string('category')->toString(),
        ];

        $query = Expense::query()
            ->whereBetween('spent_at', [$filters['from'], $filters['to']])
            ->when($filters['category'], fn (Builder $q, string $c) => $q->where('category', $c));

        return Inertia::render('Expenses/Index', [
            'expenses' => (clone $query)->latest('spent_at')->latest('id')->paginate(25)->withQueryString(),
            'total' => round((float) (clone $query)->sum('amount'), 2),
            'filters' => $filters,
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Expense::create([...$request->validate($this->rules()), 'user_id' => $request->user()?->id]);

        return back()->with('success', 'Expense added.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validate($this->rules()));

        return back()->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'spent_at' => ['required', 'date'],
        ];
    }
}
