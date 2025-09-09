<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanType;
use App\Models\LoanRepayment;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function index()
    {
        $loans = Loan::with(['employee', 'loanType'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $loanTypes = LoanType::pluck('name', 'id');

        return view('admin.loans.index', compact('loans', 'loanTypes'));
    }

    public function create()
    {
        $loanTypes = LoanType::pluck('name', 'id');
        $employees = \App\Models\Employee::where('is_active', true)
            ->orderBy('first_name')
            ->get()
            ->pluck('full_name', 'id');
            
        return view('admin.loans.create', compact('loanTypes', 'employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'loan_type_id' => 'required|exists:loan_types,id',
            'amount' => 'required|numeric|min:0',
            'tenure_months' => 'required|integer|min:1',
            'interest_rate' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'status' => 'required|in:pending,approved,rejected,completed',
        ]);

        $loan = Loan::create($validated);

        // Calculate monthly repayment amount
        $monthlyInterest = ($validated['amount'] * $validated['interest_rate'] / 100) / 12;
        $monthlyPrincipal = $validated['amount'] / $validated['tenure_months'];
        $monthlyRepayment = $monthlyPrincipal + $monthlyInterest;

        // Create repayment schedule
        for ($i = 1; $i <= $validated['tenure_months']; $i++) {
            $dueDate = (new \DateTime($validated['start_date']))
                ->modify("+$i months")
                ->format('Y-m-d');

            LoanRepayment::create([
                'loan_id' => $loan->id,
                'month' => $i,
                'due_date' => $dueDate,
                'principal' => $monthlyPrincipal,
                'interest' => $monthlyInterest,
                'total_amount' => $monthlyRepayment,
                'status' => 'pending',
            ]);
        }

        return redirect()->route('admin.loans.index')
            ->with('success', 'Loan created successfully');
    }

    public function edit(Loan $loan)
    {
        $loanTypes = LoanType::pluck('name', 'id');
        return view('admin.loans.edit', compact('loan', 'loanTypes'));
    }

    public function update(Request $request, Loan $loan)
    {
        $validated = $request->validate([
            'loan_type_id' => 'required|exists:loan_types,id',
            'amount' => 'required|numeric|min:0',
            'tenure_months' => 'required|integer|min:1',
            'interest_rate' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'status' => 'required|in:pending,approved,rejected,completed',
        ]);

        $loan->update($validated);

        // Recalculate repayment schedule
        $loan->loanRepayments()->delete();

        $monthlyInterest = ($validated['amount'] * $validated['interest_rate'] / 100) / 12;
        $monthlyPrincipal = $validated['amount'] / $validated['tenure_months'];
        $monthlyRepayment = $monthlyPrincipal + $monthlyInterest;

        for ($i = 1; $i <= $validated['tenure_months']; $i++) {
            $dueDate = (new \DateTime($validated['start_date']))
                ->modify("+$i months")
                ->format('Y-m-d');

            LoanRepayment::create([
                'loan_id' => $loan->id,
                'month' => $i,
                'due_date' => $dueDate,
                'principal' => $monthlyPrincipal,
                'interest' => $monthlyInterest,
                'total_amount' => $monthlyRepayment,
                'status' => 'pending',
            ]);
        }

        return redirect()->route('admin.loans.index')
            ->with('success', 'Loan updated successfully');
    }

    public function approve(Loan $loan)
    {
        $loan->status = 'approved';
        $loan->approved_by = auth()->id();
        $loan->approved_at = now();
        $loan->save();

        return redirect()->route('admin.loans.index')
            ->with('success', 'Loan approved successfully');
    }

    public function reject(Loan $loan)
    {
        $loan->status = 'rejected';
        $loan->rejected_by = auth()->id();
        $loan->rejected_at = now();
        $loan->save();

        return redirect()->route('admin.loans.index')
            ->with('success', 'Loan rejected successfully');
    }

    public function repay(LoanRepayment $repayment)
    {
        $repayment->status = 'paid';
        $repayment->paid_at = now();
        $repayment->save();

        // Update loan status if all repayments are paid
        $loan = $repayment->loan;
        if ($loan->loanRepayments()->where('status', 'pending')->count() === 0) {
            $loan->status = 'completed';
            $loan->completed_at = now();
            $loan->save();
        }

        return redirect()->route('admin.loans.show', $loan->id)
            ->with('success', 'Loan repayment recorded successfully');
    }

    public function show(Loan $loan)
    {
        return view('admin.loans.show', compact('loan'));
    }
}
