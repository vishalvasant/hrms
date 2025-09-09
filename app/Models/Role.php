<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Role extends Model
{
    protected $fillable = [
        'name',
        'description',
        'permissions'
    ];

    protected $casts = [
        'permissions' => 'array'
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function hasPermission($permission)
    {
        return in_array($permission, $this->permissions ?? []);
    }

    public function assignPermission($permission)
    {
        $this->permissions = array_merge($this->permissions ?? [], [$permission]);
        $this->save();
    }

    public function removePermission($permission)
    {
        $this->permissions = array_diff($this->permissions ?? [], [$permission]);
        $this->save();
    }

    public function syncPermissions(array $permissions)
    {
        $this->permissions = array_values(array_filter($permissions));
        $this->save();
    }

    public function getAllPermissions(): Collection
    {
        return collect(config('permissions'));
    }

    public function getAssignedPermissions(): Collection
    {
        return collect($this->permissions ?? []);
    }

    public function getUnassignedPermissions(): Collection
    {
        return $this->getAllPermissions()->diff($this->getAssignedPermissions());
    }

    public function hasAllPermissions(): bool
    {
        return $this->getUnassignedPermissions()->isEmpty();
    }

    public function hasAnyPermission(array $permissions): bool
    {
        return collect($permissions)->intersect($this->permissions ?? [])->isNotEmpty();
    }

    public function can($permission): bool
    {
        return $this->hasPermission($permission);
    }

    public function cannot($permission): bool
    {
        return !$this->hasPermission($permission);
    }

    public function hasModulePermission(string $module): bool
    {
        return $this->permissions
            ?->filter(fn($perm) => Str::startsWith($perm, $module . '.'))
            ->isNotEmpty();
    }

    public function getModulePermissions(string $module): Collection
    {
        return $this->permissions
            ?->filter(fn($perm) => Str::startsWith($perm, $module . '.'))
            ->map(fn($perm) => Str::after($perm, $module . '.'));
    }

    public function hasAllModulePermissions(string $module): bool
    {
        $modulePermissions = $this->getAllPermissions()
            ->filter(fn($perm) => Str::startsWith($perm, $module . '.'));

        return $this->getModulePermissions($module)->count() === $modulePermissions->count();
    }

    public function canAccessModule(string $module): bool
    {
        return $this->hasModulePermission($module);
    }

    public function getModuleAccessLevel(string $module): string
    {
        $permissions = $this->getModulePermissions($module);
        
        if ($permissions->isEmpty()) {
            return 'none';
        }

        if ($permissions->contains('view') && $permissions->contains('create') && 
            $permissions->contains('edit') && $permissions->contains('delete')) {
            return 'full';
        }

        if ($permissions->contains('view')) {
            return 'view';
        }

        return 'partial';
    }
}
