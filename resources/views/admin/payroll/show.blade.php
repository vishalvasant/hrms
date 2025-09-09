@extends('layouts.admin')

@section('title', 'Payroll Details')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-semibold text-gray-800">Payroll Details</h3>
        <div class="flex space-x-4">
            @if($payroll->status == 'draft')
                <form action="{{ route('admin.payroll.approve', $payroll) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">
                        Approve
                    </button>
                </form>
                <form action="{{ route('admin.payroll.reject', $payroll) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700">
                        Reject
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Employee Information -->
        <div class="bg-gray-50 p-4 rounded-lg">
            <h4 class="text-lg font-semibold mb-4">Employee Information</h4>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-600">Employee Name:</span>
                    <span>{{ $payroll->employee->first_name }} {{ $payroll->employee->last_name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Department:</span>
                    <span>{{ $payroll->employee->department->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Designation:</span>
                    <span>{{ $payroll->employee->designation->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Employee ID:</span>
                    <span>{{ $payroll->employee->employee_id }}</span>
                </div>
            </div>
        </div>

        <!-- Pay Period Information -->
        <div class="bg-gray-50 p-4 rounded-lg">
            <h4 class="text-lg font-semibold mb-4">Pay Period Information</h4>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-600">Month:</span>
                    <span>{{ $payroll->month }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Year:</span>
                    <span>{{ $payroll->year }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Status:</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                        @if($payroll->status == 'approved') bg-green-100 text-green-800 
                        @elseif($payroll->status == 'rejected') bg-red-100 text-red-800 
                        @else bg-yellow-100 text-yellow-800 @endif">
                        {{ ucfirst($payroll->status) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Salary Details -->
    <div class="mt-6">
        <h4 class="text-lg font-semibold mb-4">Salary Details</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Earnings -->
            <div class="bg-gray-50 p-4 rounded-lg">
                <h5 class="text-lg font-medium mb-4">Earnings</h5>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Basic Salary:</span>
                        <span>{{ number_format($payroll->basic_salary, 2) }}</span>
                    </div>
                    @foreach($payroll->salaryComponents as $component)
                        @if($component->is_earning)
                            <div class="flex justify-between">
                                <span class="text-gray-600">{{ $component->salaryComponent->name }}:</span>
                                <span>{{ number_format($component->amount, 2) }}</span>
                            </div>
                        @endif
                    @endforeach
                    <div class="flex justify-between font-semibold">
                        <span>Total Earnings:</span>
                        <span>{{ number_format($payroll->getTotalEarnings(), 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Deductions -->
            <div class="bg-gray-50 p-4 rounded-lg">
                <h5 class="text-lg font-medium mb-4">Deductions</h5>
                <div class="space-y-2">
                    @foreach($payroll->salaryComponents as $component)
                        @if(!$component->is_earning)
                            <div class="flex justify-between">
                                <span class="text-gray-600">{{ $component->salaryComponent->name }}:</span>
                                <span>{{ number_format($component->amount, 2) }}</span>
                            </div>
                        @endif
                    @endforeach
                    <div class="flex justify-between font-semibold">
                        <span>Total Deductions:</span>
                        <span>{{ number_format($payroll->getTotalDeductions(), 2) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-xl mt-4">
                        <span>Net Salary:</span>
                        <span>{{ number_format($payroll->getNetSalary(), 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
