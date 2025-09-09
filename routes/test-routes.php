<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

Route::get('/test-auth', function () {
    if (!auth()->check()) {
        return response()->json(['error' => 'Not authenticated'], 401);
    }

    $user = auth()->user();
    
    // Get direct database permissions
    $directPermissions = DB::table('permissions')
        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
        ->join('roles', 'role_has_permissions.role_id', '=', 'roles.id')
        ->join('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
        ->where('model_has_roles.model_id', $user->id)
        ->where('model_has_roles.model_type', 'App\\Models\\User')
        ->select('permissions.name')
        ->pluck('name')
        ->toArray();

    // Get permissions through Spatie
    $spatiePermissions = $user->getAllPermissions()->pluck('name')->toArray();
    
    // Get user roles
    $roles = $user->getRoleNames()->toArray();
    
    // Check specific permissions
    $canViewEmployee = $user->can('employee.view');
    $canCreateEmployee = $user->can('employee.create');
    
    // Get all available permissions
    $allPermissions = Permission::all()->pluck('name')->toArray();
    
    // Check cache status
    $cacheKey = 'spatie.permission.cache';
    $cachedPermissions = app('cache')->get($cacheKey);
    
    return response()->json([
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $roles,
            'has_super_admin_role' => $user->hasRole('Super Admin'),
            'direct_permissions_count' => count($directPermissions),
            'spatie_permissions_count' => count($spatiePermissions),
            'all_permissions_count' => count($allPermissions),
            'can_view_employee' => $canViewEmployee,
            'can_create_employee' => $canCreateEmployee,
        ],
        'permissions' => [
            'direct' => $directPermissions,
            'spatie' => $spatiePermissions,
            'all' => $allPermissions,
        ],
        'cache' => [
            'key' => $cacheKey,
            'exists' => !is_null($cachedPermissions),
        ],
        'debug' => [
            'user_class' => get_class($user),
            'traits' => class_uses($user),
            'spatie_version' => \Composer\InstalledVersions::getVersion('spatie/laravel-permission'),
        ]
    ]);
})->middleware('auth');
