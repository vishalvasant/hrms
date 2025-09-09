@extends('layouts.admin')

@section('title', 'Payroll Management')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-semibold text-gray-800">Payroll Management</h3>
        <div class="flex space-x-4">
            <div class="relative">
                <select onchange="window.location.href=this.value" 
                        class="block w-48 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="{{ route('admin.payroll.index') }}">All Status</option>
                    <option value="{{ route('admin.payroll.index', ['status' => 'draft']) }}">Draft</option>
                    <option value="{{ route('admin.payroll.index', ['status' => 'approved']) }}">Approved</option>
                    <option value="{{ route('admin.payroll.index', ['status' => 'rejected']) }}">Rejected</option>
                </select>
            </div>
            <div class="flex space-x-2">
                <input type="month" id="payrollMonth" 
                       class="block w-48 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <button onclick="generatePayroll()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                    Generate Payroll
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Basic Salary</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Earnings</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deductions</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Net Salary</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($payrolls as $payroll)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $payroll->employee->first_name }} {{ $payroll->employee->last_name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $payroll->month }}/{{ $payroll->year }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ number_format($payroll->basic_salary, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ number_format($payroll->getTotalEarnings(), 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ number_format($payroll->getTotalDeductions(), 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ number_format($payroll->getNetSalary(), 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                @if($payroll->status == 'approved') bg-green-100 text-green-800 
                                @elseif($payroll->status == 'rejected') bg-red-100 text-red-800 
                                @else bg-yellow-100 text-yellow-800 @endif">
                                {{ ucfirst($payroll->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <a href="{{ route('admin.payroll.show', $payroll) }}" 
                               class="text-blue-600 hover:text-blue-900 mr-2">
                                View Details
                            </a>
                            @if($payroll->status == 'draft')
                                <form action="{{ route('admin.payroll.approve', $payroll) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" 
                                            class="text-green-600 hover:text-green-900 mr-2">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.payroll.reject', $payroll) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-900">
                                        Reject
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $payrolls->links() }}
    </div>
</div>

@push('scripts')
<script>
    function generatePayroll() {
        const month = document.getElementById('payrollMonth').value;
        if (!month) {
            alert('Please select a month');
            return;
        }

        const [year, monthNumber] = month.split('-');
        window.location.href = `{{ route('admin.payroll.generate') }}?month=${monthNumber}&year=${year}`;
    }
</script>
@endpush
@endsection
