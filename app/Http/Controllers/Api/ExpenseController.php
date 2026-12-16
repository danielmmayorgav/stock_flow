<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $expenses = Expense::with('user:id,name')
            ->between(
                $request->input('from', now()->startOfMonth()->toDateString()),
                $request->input('to', now()->toDateString())
            )
            ->when($request->category, fn ($q, $c) => $q->where('category', $c))
            ->orderByDesc('date')->latest('id')
            ->get();

        return [
            'expenses' => $expenses,
            'total' => $expenses->sum('amount'),
            'categories' => Expense::CATEGORIES,
        ];
    }

    public function store(ExpenseRequest $request)
    {
        $expense = Expense::create($request->validated() + ['user_id' => $request->user()->id]);

        return response()->json($expense, 201);
    }

    public function update(ExpenseRequest $request, Expense $expense)
    {
        $expense->update($request->validated());

        return $expense;
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return response()->noContent();
    }
}
