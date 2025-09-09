@extends('layouts.admin')

@section('title', 'Create Department')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-semibold mb-6">Create New Department</h2>
        
        <form action="{{ route('admin.departments.store') }}" method="POST">
            @csrf
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Department Information -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-700 border-b pb-2 mb-4">Department Information</h3>
                    
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Department Name *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               required>
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea name="description" id="description" rows="3"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                <!-- Department Head -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-700 border-b pb-2 mb-4">Department Head</h3>
                    
                    <div>
                        <label for="manager_id" class="block text-sm font-medium text-gray-700">Manager</label>
                        <select name="manager_id" id="manager_id" 
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Select Manager</option>
                            @foreach($employees as $id => $name)
                                <option value="{{ $id }}" {{ old('manager_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('manager_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div class="mt-6">
                        <div class="flex items-center">
                            <input id="is_active" name="is_active" type="checkbox" 
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                   {{ old('is_active', true) ? 'checked' : '' }}>
                            <label for="is_active" class="ml-2 block text-sm text-gray-900">
                                Active Department
                            </label>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Inactive departments won't be available for new assignments.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="flex items-center justify-end mt-6 space-x-4">
                <a href="{{ route('admin.departments.index') }}" 
                   class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    Cancel
                </a>
                <button type="submit" 
                        class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    Create Department
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Initialize any JavaScript functionality here
    document.addEventListener('DOMContentLoaded', function() {
        // You can add any client-side validation or interactions here
    });
</script>
@endpush

@endsection
