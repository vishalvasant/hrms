@extends('layouts.admin')

@section('title', 'Edit Loan Request')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="mb-4">
        <h3 class="text-lg font-semibold text-gray-800">Edit Loan Request</h3>
    </div>

    <form action="{{ route('admin.loans.update', $loan) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <!-- Employee Selection -->
            <div>
                <label for="employee_id" class="block text-sm font-medium text-gray-700">Employee</label>
                <select name="employee_id" id="employee_id" 
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('employee_id') border-red-500 @enderror"
                        required>
                    <option value="">Select Employee</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" {{ $loan->employee_id == $employee->id ? 'selected' : '' }}>
                            {{ $employee->first_name }} {{ $employee->last_name }} - {{ $employee->employee_id }}
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Loan Type -->
            <div>
                <label for="loan_type_id" class="block text-sm font-medium text-gray-700">Loan Type</label>
                <select name="loan_type_id" id="loan_type_id" 
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('loan_type_id') border-red-500 @enderror"
                        required>
                    <option value="">Select Loan Type</option>
                    @foreach($loanTypes as $type)
                        <option value="{{ $type->id }}" {{ $loan->loan_type_id == $type->id ? 'selected' : '' }}>
                            {{ $type->name }} - {{ $type->description }}
                        </option>
                    @endforeach
                </select>
                @error('loan_type_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Loan Amount -->
            <div>
                <label for="amount" class="block text-sm font-medium text-gray-700">Loan Amount</label>
                <div class="mt-1 relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="text-gray-500 sm:text-sm">₹</span>
                    </div>
                    <input type="number" name="amount" id="amount" 
                           class="pl-7 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('amount') border-red-500 @enderror"
                           step="0.01" min="0" value="{{ old('amount', $loan->amount) }}" required>
                </div>
                @error('amount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tenure -->
            <div>
                <label for="tenure_months" class="block text-sm font-medium text-gray-700">Tenure (Months)</label>
                <input type="number" name="tenure_months" id="tenure_months" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('tenure_months') border-red-500 @enderror"
                       min="1" value="{{ old('tenure_months', $loan->tenure_months) }}" required>
                @error('tenure_months')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Interest Rate -->
            <div>
                <label for="interest_rate" class="block text-sm font-medium text-gray-700">Interest Rate (%)</label>
                <div class="mt-1 relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="text-gray-500 sm:text-sm">%</span>
                    </div>
                    <input type="number" name="interest_rate" id="interest_rate" 
                           class="pl-7 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('interest_rate') border-red-500 @enderror"
                           step="0.01" min="0" value="{{ old('interest_rate', $loan->interest_rate) }}" required>
                </div>
                @error('interest_rate')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Start Date -->
            <div>
                <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                <input type="date" name="start_date" id="start_date" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('start_date') border-red-500 @enderror"
                       min="{{ now()->format('Y-m-d') }}" value="{{ old('start_date', $loan->start_date->format('Y-m-d')) }}" required>
                @error('start_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" id="status" 
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('status') border-red-500 @enderror"
                        required>
                    <option value="pending" {{ $loan->status == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ $loan->status == 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ $loan->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="completed" {{ $loan->status == 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea name="description" id="description" rows="3"
                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('description') border-red-500 @enderror"
                          required>{{ old('description', $loan->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" 
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                Update Loan Request
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    // Calculate monthly repayment amount when inputs change
    const amountInput = document.getElementById('amount');
    const tenureInput = document.getElementById('tenure_months');
    const interestInput = document.getElementById('interest_rate');
    const startDateInput = document.getElementById('start_date');

    function calculateRepayment() {
        if (!amountInput.value || !tenureInput.value || !interestInput.value) return;

        const amount = parseFloat(amountInput.value);
        const tenure = parseInt(tenureInput.value);
        const interest = parseFloat(interestInput.value) / 100;

        // Calculate monthly interest
        const monthlyInterest = (amount * interest) / 12;
        // Calculate monthly principal
        const monthlyPrincipal = amount / tenure;
        // Calculate total monthly repayment
        const monthlyRepayment = monthlyPrincipal + monthlyInterest;

        // Show repayment summary
        const summary = document.getElementById('repaymentSummary');
        if (summary) {
            summary.innerHTML = `
                <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-700">Loan Repayment Summary</h4>
                    <div class="mt-2 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Monthly Principal:</span>
                            <span>₹${monthlyPrincipal.toFixed(2)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Monthly Interest:</span>
                            <span>₹${monthlyInterest.toFixed(2)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total Monthly Repayment:</span>
                            <span class="font-semibold">₹${monthlyRepayment.toFixed(2)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total Interest:</span>
                            <span>₹${(monthlyInterest * tenure).toFixed(2)}</span>
                        </div>
                    </div>
                </div>
            `;
        }
    }

    // Add event listeners
    amountInput.addEventListener('input', calculateRepayment);
    tenureInput.addEventListener('input', calculateRepayment);
    interestInput.addEventListener('input', calculateRepayment);
</script>
@endpush
@endsection
