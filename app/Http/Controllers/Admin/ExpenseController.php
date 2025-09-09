<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index()
    {
        $expenses = Expense::with(['category', 'approvedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $categories = ExpenseCategory::pluck('name', 'id');

        return view('admin.expenses.index', compact('expenses', 'categories'));
    }

    public function create()
    {
        $categories = ExpenseCategory::pluck('name', 'id');
        return view('admin.expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'description' => 'required|string',
            'invoice' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        if ($request->hasFile('invoice')) {
            $validated['invoice'] = $request->file('invoice')->store('invoices');
        }

        $expense = Expense::create($validated);

        if ($validated['status'] === 'approved') {
            $expense->approved_by = auth()->id();
            $expense->approved_at = now();
            $expense->save();
        }

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Expense recorded successfully');
    }

    public function edit(Expense $expense)
    {
        $categories = ExpenseCategory::pluck('name', 'id');
        return view('admin.expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'description' => 'required|string',
            'invoice' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        if ($request->hasFile('invoice')) {
            if ($expense->invoice) {
                \Storage::delete($expense->invoice);
            }
            $validated['invoice'] = $request->file('invoice')->store('invoices');
        }

        $expense->update($validated);

        if ($validated['status'] === 'approved') {
            $expense->approved_by = auth()->id();
            $expense->approved_at = now();
        } else {
            $expense->approved_by = null;
            $expense->approved_at = null;
        }

        $expense->save();

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Expense updated successfully');
    }

    public function approve(Expense $expense)
    {
        $expense->status = 'approved';
        $expense->approved_by = auth()->id();
        $expense->approved_at = now();
        $expense->save();

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Expense approved successfully');
    }

    public function reject(Expense $expense)
    {
        $expense->status = 'rejected';
        $expense->approved_by = null;
        $expense->approved_at = null;
        $expense->save();

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Expense rejected successfully');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->invoice) {
            \Storage::delete($expense->invoice);
        }
        $expense->delete();

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Expense deleted successfully');
    }

    public function show(Expense $expense)
    {
        return view('admin.expenses.show', compact('expense'));
    }
}
