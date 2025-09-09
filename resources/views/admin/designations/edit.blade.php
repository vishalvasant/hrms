@extends('layouts.admin')

@section('title', 'Edit Designation: ' . $designation->title)

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-semibold mb-6">Edit Designation: {{ $designation->title }}</h2>
        
        <form action="{{ route('admin.designations.update', $designation) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Designation Information -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-700 border-b pb-2 mb-4">Designation Details</h3>
                    
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700">Designation Title *</label>
                        <input type="text" name="title" id="title" value="{{ old('title', $designation->title) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               required>
                        @error('title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="grade" class="block text-sm font-medium text-gray-700">Grade Level *</label>
                        <input type="number" name="grade" id="grade" min="1" value="{{ old('grade', $designation->grade) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               required>
                        <p class="mt-1 text-xs text-gray-500">Lower numbers indicate higher seniority (e.g., 1 = Executive Level)</p>
                        @error('grade')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                <!-- Additional Information -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-700 border-b pb-2 mb-4">Additional Information</h3>
                    
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea name="description" id="description" rows="4"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $designation->description) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Brief description of the designation's responsibilities and requirements</p>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div class="mt-6">
                        <div class="flex items-center">
                            <input id="is_active" name="is_active" type="checkbox" 
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                   {{ old('is_active', $designation->is_active) ? 'checked' : '' }}>
                            <label for="is_active" class="ml-2 block text-sm text-gray-900">
                                Active Designation
                            </label>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Inactive designations won't be available for new employee assignments.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="flex items-center justify-between mt-6 pt-6 border-t border-gray-200">
                <div>
                    <button type="button" onclick="confirmDelete()"
                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                        Delete Designation
                    </button>
                </div>
                <div class="flex space-x-4">
                    <a href="{{ route('admin.designations.index') }}" 
                       class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Update Designation
                    </button>
                </div>
            </div>
        </form>
        
        <!-- Delete Form (Hidden by default) -->
        <form id="deleteForm" action="{{ route('admin.designations.destroy', $designation) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

@push('scripts')
<script>
    function confirmDelete() {
        if (confirm('Are you sure you want to delete this designation? This action cannot be undone.')) {
            document.getElementById('deleteForm').submit();
        }
    }
</script>
@endpush

@endsection
