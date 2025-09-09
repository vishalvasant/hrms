<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUserExists
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if admin user exists
        $adminExists = User::role('Admin')->exists();
        
        // If no admin exists and we're not on the setup page, redirect to setup
        if (!$adminExists && !$request->is('setup*') && !$request->is('_debugbar*')) {
            return redirect()->route('setup.admin');
        }
        
        // If admin exists and we're on the setup page, redirect to dashboard
        if ($adminExists && $request->is('setup*')) {
            return redirect()->route('dashboard');
        }
        
        return $next($request);
    }
}
