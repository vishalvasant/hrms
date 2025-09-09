@extends('layouts.admin')

@section('title', 'Edit Role')

@section('content')
<div class="bg-white p-6 rounded-lg shadow">
    <div class="mb-4">
        <h3 class="text-lg font-semibold text-gray-800">Edit Role</h3>
    </div>

    <form action="{{ route('admin.roles.update', $role) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <!-- Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Role Name</label>
                <input type="text" name="name" id="name" 
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                       value="{{ old('name', $role->name) }}" required>
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea name="description" id="description" rows="3"
                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('description') border-red-500 @enderror"
                          required>{{ old('description', $role->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Permissions -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Permissions</label>
                <div class="mt-2 space-y-2">
                    @foreach(config('permissions') as $permission)
                        <div class="flex items-center">
                            <input type="checkbox" name="permissions[]" id="permission-{{ $permission }}" value="{{ $permission }}"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                   {{ in_array($permission, $role->permissions ?? []) ? 'checked' : '' }}>
                            <label for="permission-{{ $permission }}" class="ml-3 block text-sm text-gray-700">
                                {{ $permission }}
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('permissions')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" 
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                Update Role
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    // Toggle all permissions
    const toggleAllButton = document.createElement('button');
    toggleAllButton.className = 'text-sm text-gray-600 hover:text-gray-900 mb-2';
    toggleAllButton.innerHTML = 'Toggle All';
    document.querySelector('.space-y-4').insertBefore(toggleAllButton, document.querySelector('.space-y-4').children[2]);

    toggleAllButton.addEventListener('click', function() {
        const checkboxes = document.querySelectorAll('input[type="checkbox"][name="permissions[]"]');
        const checked = !Array.from(checkboxes).some(cb => cb.checked);
        
        checkboxes.forEach(cb => cb.checked = checked);
    });

    // Show warning if removing permissions from users
    const form = document.querySelector('form');
    const originalPermissions = new Set(JSON.parse(JSON.stringify(@json($role->permissions))));

    form.addEventListener('submit', function(e) {
        const currentPermissions = new Set(
            Array.from(document.querySelectorAll('input[type="checkbox"][name="permissions[]"]:checked']).map(cb => cb.value)
        );

        const removedPermissions = new Set([...originalPermissions].filter(x => !currentPermissions.has(x)));
        
        if (removedPermissions.size > 0) {
            if (!confirm('Warning: You are about to remove permissions from users. Are you sure?')) {
                e.preventDefault();
            }
        }
    });
</script>
@endpush
@endsection
