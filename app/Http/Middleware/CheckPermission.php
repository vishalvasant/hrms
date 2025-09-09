<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        $user = Auth::user();

        // If no user is authenticated, redirect to login
        if (!$user) {
            return redirect()->route('login');
        }

        // Super admin bypasses all permission checks
        if ($user->hasRole('Admin')) {
            return $next($request);
        }

        // Check if user has any of the required permissions
        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return $next($request);
            }
        }

        // If no permissions matched, check for role-based access
        $routeName = $request->route()->getName();
        $routeParts = explode('.', $routeName);
        $module = $routeParts[0] ?? null;
        $action = $routeParts[1] ?? null;

        // Map common actions to permissions
        $actionMap = [
            'index' => 'view',
            'show' => 'view',
            'create' => 'create',
            'store' => 'create',
            'edit' => 'edit',
            'update' => 'edit',
            'destroy' => 'delete',
        ];

        if ($module && $action && isset($actionMap[$action])) {
            $permission = $actionMap[$action] . '_' . $module;
            if ($user->hasPermissionTo($permission)) {
                return $next($request);
            }
        }

        // If no permission is found, check for a global view permission
        if ($module && $user->can('view_' . $module)) {
            return $next($request);
        }

        // If no permission is found and it's an API request, return 403
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'You do not have permission to access this resource.',
            ], 403);
        }

        // For web requests, redirect back with error
        return redirect()->back()->with('error', 'You do not have permission to access this page.');
    }
}
