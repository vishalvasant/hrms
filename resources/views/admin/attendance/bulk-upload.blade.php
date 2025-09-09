@extends('layouts.admin')

@section('title', 'Bulk Upload Attendance')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-lg font-semibold text-gray-800">Bulk Upload Attendance</h3>
        <a href="{{ route('admin.attendance.index') }}" 
           class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-gray-600 hover:bg-gray-700">
            Back to Attendance
        </a>
    </div>

    <div class="bg-white p-6 rounded-lg border border-gray-200">
        <div class="mb-6">
            <h4 class="text-md font-medium text-gray-900 mb-2">Instructions</h4>
            <ul class="list-disc pl-5 text-gray-600 space-y-1">
                <li>Download the template file below and fill in the attendance data.</li>
                <li>Ensure the employee ID matches the system records.</li>
                <li>Date format must be YYYY-MM-DD (e.g., 2023-10-15).</li>
                <li>Time format must be HH:MM in 24-hour format (e.g., 09:00, 17:30).</li>
                <li>Status must be one of: present, absent, half_day, late, on_leave.</li>
            </ul>
        </div>

        <div class="mb-6">
            <a href="{{ route('admin.attendance.download-template') }}" 
               class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="-ml-1 mr-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
                Download Template
            </a>
        </div>

        <form action="{{ route('admin.attendance.bulk') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            
            <div>
                <label for="month" class="block text-sm font-medium text-gray-700">Month</label>
                <input type="month" name="month" id="month" 
                       value="{{ now()->format('Y-m') }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                       required>
                @error('month')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="attendance_file" class="block text-sm font-medium text-gray-700">Attendance File</label>
                <div class="mt-1 flex items-center">
                    <input type="file" name="attendance_file" id="attendance_file" 
                           class="block w-full text-sm text-gray-500
                                  file:mr-4 file:py-2 file:px-4
                                  file:rounded-md file:border-0
                                  file:text-sm file:font-semibold
                                  file:bg-blue-50 file:text-blue-700
                                  hover:file:bg-blue-100"
                           accept=".csv, .xls, .xlsx"
                           required>
                </div>
                @error('attendance_file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">Accepted file types: CSV, XLS, XLSX (Max: 2MB)</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                    Upload & Process
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Client-side validation for file size
    document.getElementById('attendance_file').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const maxSize = 2 * 1024 * 1024; // 2MB in bytes
        
        if (file && file.size > maxSize) {
            alert('File size must be less than 2MB');
            this.value = ''; // Clear the file input
        }
    });
</script>
@endpush
@endsection
