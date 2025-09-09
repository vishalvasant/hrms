@extends('layouts.admin')

@section('title', 'Edit Leave Request')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-800">Edit Leave Request</h2>
        <a href="{{ route('admin.leaves.index') }}" 
           class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
            Back to List
        </a>
    </div>

    <form action="{{ route('admin.leaves.update', ['leave' => $leave->id]) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Employee Info (Readonly) -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Employee</label>
                <div class="mt-1 p-2 bg-gray-100 rounded-md">
                    {{ $leave->employee->first_name }} {{ $leave->employee->last_name }}
                    ({{ $leave->employee->employee_id }})
                </div>
            </div>

            <!-- Leave Type -->
            <div>
                <label for="leave_type_id" class="block text-sm font-medium text-gray-700">Leave Type</label>
                <select name="leave_type_id" id="leave_type_id" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    @foreach($leaveTypes as $id => $name)
                        <option value="{{ $id }}" {{ $leave->leave_type_id == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                @error('leave_type_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Date Range -->
            <div>
                <label for="from_date" class="block text-sm font-medium text-gray-700">From Date</label>
                <input type="date" name="from_date" id="from_date" required
                       value="{{ old('from_date', $leave->from_date ? $leave->from_date->format('Y-m-d') : '') }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                       onchange="updateDays()">
                @error('from_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="to_date" class="block text-sm font-medium text-gray-700">To Date</label>
                <input type="date" name="to_date" id="to_date" required
                       value="{{ old('to_date', $leave->to_date ? $leave->to_date->format('Y-m-d') : '') }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                       onchange="updateDays()">
                <div class="mt-1 text-sm text-gray-500">
                    <span id="daysCount">{{ $leave->days }} {{ Str::plural('day', $leave->days) }}</span>
                </div>
                @error('to_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" id="status" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="pending" {{ $leave->status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ $leave->status === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ $leave->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Reason -->
        <div>
            <label for="reason" class="block text-sm font-medium text-gray-700">Reason</label>
            <textarea name="reason" id="reason" rows="3" required
                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">{{ old('reason', $leave->reason) }}</textarea>
            @error('reason')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Buttons -->
        <div class="flex justify-end space-x-4 pt-6">
            <a href="{{ route('admin.leaves.index') }}" 
               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Cancel
            </a>
            <button type="submit" 
                    class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-save mr-2"></i> Update Leave Request
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function updateDays() {
        const fromDate = new Date(document.getElementById('from_date').value);
        const toDate = new Date(document.getElementById('to_date').value);
        
        if (fromDate && toDate && fromDate <= toDate) {
            const diffTime = Math.abs(toDate - fromDate);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; // +1 to include both start and end dates
            document.getElementById('daysCount').textContent = diffDays + ' day' + (diffDays !== 1 ? 's' : '');
        } else {
            document.getElementById('daysCount').textContent = '0 days';
        }
    }

    // Initialize date pickers
    document.addEventListener('DOMContentLoaded', function() {
        // Update to_date min when from_date changes
        document.getElementById('from_date').addEventListener('change', function() {
            document.getElementById('to_date').min = this.value;
            updateDays();
        });
        
        // Initial update of days
        updateDays();
    });
</script>
@endpush
@endsection
