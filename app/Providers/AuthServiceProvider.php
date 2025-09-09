<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Implicitly grant "Super Admin" role all permissions
        // This works in the app by using gate-related functions like auth()->user->can() and @can()
        Gate::before(function (User $user, $ability) {
            return $user->hasRole('Admin') ? true : null;
        });

        // Register permissions for the application
        $this->registerPermissions();
    }

    /**
     * Dynamically register permissions.
     */
    protected function registerPermissions(): void
    {
        try {
            // Get all permissions from the database
            $permissions = Permission::all();
            
            // Define a gate for each permission
            foreach ($permissions as $permission) {
                Gate::define($permission->name, function (User $user) use ($permission) {
                    return $user->hasPermissionTo($permission);
                });
            }
        } catch (\Exception $e) {
            // This is to handle the case where the permissions table doesn't exist yet
            // during the first migration
            return;
        }
    }
}
