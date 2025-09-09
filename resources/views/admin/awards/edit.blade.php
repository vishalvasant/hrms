@extends('layouts.admin')

@section('title', 'Edit Award')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="mb-4">
        <h3 class="text-lg font-semibold text-gray-800">Edit Award</h3>
    </div>

    <form action="{{ route('admin.awards.update', $award) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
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
                    @foreach($employees as $id => $name)
                        <option value="{{ $id }}" {{ $selectedEmployeeId == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Award Type -->
            <div>
                <label for="type" class="block text-sm font-medium text-gray-700">Award Type</label>
                <input type="text" name="type" id="type" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('type') border-red-500 @enderror"
                       value="{{ old('type', $award->type) }}" required>
                @error('type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700">Award Title</label>
                <input type="text" name="title" id="title" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('title') border-red-500 @enderror"
                       value="{{ old('title', $award->title) }}" required>
                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Points -->
            <div>
                <label for="points" class="block text-sm font-medium text-gray-700">Points</label>
                <input type="number" name="points" id="points" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('points') border-red-500 @enderror"
                       min="0" value="{{ old('points', $award->points) }}" required>
                @error('points')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Date -->
            <div>
                <label for="date" class="block text-sm font-medium text-gray-700">Award Date</label>
                <input type="date" name="date" id="date" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('date') border-red-500 @enderror"
                       max="{{ now()->format('Y-m-d') }}" value="{{ old('date', $awardedDate) }}" required>
                @error('date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea name="description" id="description" rows="3"
                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('description') border-red-500 @enderror"
                          required>{{ old('description', $award->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Certificate -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Award Certificate</label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                    <div class="space-y-1 text-center">
                        @if($award->certificate)
                            <div class="mb-2">
                                <a href="{{ asset($award->certificate) }}" target="_blank" 
                                   class="text-blue-600 hover:text-blue-500">
                                    View Current Certificate
                                </a>
                            </div>
                        @endif
                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="flex text-sm text-gray-600">
                            <label for="certificate" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                <span>Upload a new file</span>
                                <input id="certificate" name="certificate" type="file" class="sr-only" accept=".pdf,.jpg,.jpeg,.png">
                            </label>
                            <p class="pl-1">or drag and drop</p>
                        </div>
                        <p class="text-xs text-gray-500">PDF, JPG, PNG up to 2MB</p>
                    </div>
                </div>
                @error('certificate')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" 
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                Update Award
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    // Preview certificate file
    const certificateInput = document.getElementById('certificate');
    const previewDiv = document.createElement('div');
    previewDiv.className = 'mt-4';
    document.querySelector('.space-y-4').appendChild(previewDiv);

    certificateInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            previewDiv.innerHTML = `
                <div class="mt-2">
                    <p class="text-sm text-gray-600">Selected file: ${file.name}</p>
                    <p class="text-xs text-gray-500">Size: ${(file.size / 1024 / 1024).toFixed(2)} MB</p>
                </div>
            `;
        } else {
            previewDiv.innerHTML = '';
        }
    });
</script>
@endpush
@endsection
