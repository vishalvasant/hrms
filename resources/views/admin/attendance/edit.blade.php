@extends('layouts.admin')

@section('title', 'Edit Attendance')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-800">Edit Attendance</h2>
        <a href="{{ route('admin.attendance.index') }}" 
           class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
            Back to List
        </a>
    </div>

    <form action="{{ route('admin.attendance.update', $attendance) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Employee Info (Readonly) -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Employee</label>
                <div class="mt-1 p-2 bg-gray-100 rounded-md">
                    {{ $attendance->employee->first_name }} {{ $attendance->employee->last_name }}
                    ({{ $attendance->employee->employee_id }})
                </div>
            </div>

            <!-- Date (Readonly) -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Date</label>
                <div class="mt-1 p-2 bg-gray-100 rounded-md">
                    {{ $attendance->date->format('M d, Y') }}
                </div>
            </div>

            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" id="status" 
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                        onchange="toggleTimeFields()">
                    <option value="present" {{ $attendance->status === 'present' ? 'selected' : '' }}>Present</option>
                    <option value="absent" {{ $attendance->status === 'absent' ? 'selected' : '' }}>Absent</option>
                    <option value="half_day" {{ $attendance->status === 'half_day' ? 'selected' : '' }}>Half Day</option>
                </select>
                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Check-in Time -->
            <div id="checkInContainer" class="{{ in_array($attendance->status, ['present', 'half_day']) ? '' : 'hidden' }}">
                <label for="check_in" class="block text-sm font-medium text-gray-700">Check-in Time</label>
                <input type="time" name="check_in" id="check_in" 
                       value="{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : '' }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                @error('check_in')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Check-out Time -->
            <div id="checkOutContainer" class="{{ $attendance->status === 'present' ? '' : 'hidden' }}">
                <label for="check_out" class="block text-sm font-medium text-gray-700">Check-out Time</label>
                <input type="time" name="check_out" id="check_out" 
                       value="{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('H:i') : '' }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                @error('check_out')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Notes -->
        <div>
            <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea name="notes" id="notes" rows="3"
                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">{{ old('notes', $attendance->notes) }}</textarea>
            @error('notes')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end space-x-4 pt-6">
            <a href="{{ route('admin.attendance.index') }}" 
               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Cancel
            </a>
            <button type="submit" 
                    class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Update Attendance
            </button>
        </div>
    </form>
</div>

<script>
    function toggleTimeFields() {
        const status = document.getElementById('status').value;
        const checkInContainer = document.getElementById('checkInContainer');
        const checkOutContainer = document.getElementById('checkOutContainer');
        
        if (status === 'present') {
            checkInContainer.classList.remove('hidden');
            checkOutContainer.classList.remove('hidden');
        } else if (status === 'half_day') {
            checkInContainer.classList.remove('hidden');
            checkOutContainer.classList.add('hidden');
        } else {
            // For 'absent' status
            checkInContainer.classList.add('hidden');
            checkOutContainer.classList.add('hidden');
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        toggleTimeFields();
    });
</script>
@endsection
