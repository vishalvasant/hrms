<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\IpUtils;

class CheckForMaintenanceMode
{
    /**
     * The URIs that should be accessible while maintenance mode is enabled.
     *
     * @var array
     */
    protected $except = [
        'maintenance',
        'maintenance/*',
        'api/maintenance',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip if maintenance mode is not enabled
        if (!$this->isMaintenanceMode()) {
            return $next($request);
        }

        // Skip if the current URL is in the except list
        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        // Allow access for users with bypass permission
        if ($this->canBypassMaintenanceMode($request)) {
            return $next($request);
        }

        // Allow access for allowed IPs
        if ($this->isIpAllowed($request)) {
            return $next($request);
        }

        // If the request is an API request, return a JSON response
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Service Unavailable',
                'message' => $this->getMaintenanceMessage(),
                'retry_after' => $this->getRetryAfter(),
            ], 503);
        }

        // Otherwise, show the maintenance mode view
        return response()->view('errors.maintenance', [
            'message' => $this->getMaintenanceMessage(),
            'retryAfter' => $this->getRetryAfter(),
        ], 503);
    }

    /**
     * Determine if the application is in maintenance mode.
     *
     * @return bool
     */
    protected function isMaintenanceMode()
    {
        // First check the config
        if (config('app.maintenance.enabled', false)) {
            return true;
        }

        // Then check the database if the settings table exists
        try {
            if (app()->bound('settings')) {
                return app('settings')->get('maintenance.enabled', false);
            }
        } catch (\Exception $e) {
            // If there's an error (e.g., settings table doesn't exist), just continue
            Log::warning('Could not check maintenance mode from settings: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Determine if the request has a URI that should be accessible in maintenance mode.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function inExceptArray($request)
    {
        foreach ($this->except as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($request->fullUrlIs($except) || $request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the user can bypass maintenance mode.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function canBypassMaintenanceMode($request)
    {
        // Check if the user is authenticated
        if (!Auth::check()) {
            return false;
        }

        // Allow users with the 'bypass maintenance mode' permission
        if (Auth::user()->can('bypass maintenance mode')) {
            return true;
        }

        // Allow administrators
        if (Auth::user()->hasRole('Admin')) {
            return true;
        }

        return false;
    }

    /**
     * Determine if the request IP is allowed to access the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function isIpAllowed($request)
    {
        $allowedIps = [];

        // Get allowed IPs from config
        $configIps = config('app.maintenance.allowed_ips', []);
        if (is_string($configIps)) {
            $configIps = explode(',', $configIps);
        }
        $allowedIps = array_merge($allowedIps, $configIps);

        // Get allowed IPs from settings if available
        try {
            if (app()->bound('settings')) {
                $settingsIps = app('settings')->get('maintenance.allowed_ips', []);
                if (is_string($settingsIps)) {
                    $settingsIps = explode(',', $settingsIps);
                }
                $allowedIps = array_merge($allowedIps, (array) $settingsIps);
            }
        } catch (\Exception $e) {
            // If there's an error (e.g., settings table doesn't exist), just continue
            Log::warning('Could not get allowed IPs from settings: ' . $e->getMessage());
        }

        // Clean up the IPs
        $allowedIps = array_map('trim', $allowedIps);
        $allowedIps = array_filter($allowedIps);
        $allowedIps = array_unique($allowedIps);

        // If no IPs are allowed, return false
        if (empty($allowedIps)) {
            return false;
        }

        // Check if the request IP is in the allowed IPs
        $ip = $request->ip();
        
        return IpUtils::checkIp($ip, $allowedIps);
    }

    /**
     * Get the maintenance mode message.
     *
     * @return string
     */
    protected function getMaintenanceMessage()
    {
        // Get message from config
        $message = config('app.maintenance.message', 'The application is currently in maintenance mode. Please try again later.');

        // Get message from settings if available
        try {
            if (app()->bound('settings')) {
                $settingsMessage = app('settings')->get('maintenance.message');
                if (!empty($settingsMessage)) {
                    $message = $settingsMessage;
                }
            }
        } catch (\Exception $e) {
            // If there's an error, just use the default message
        }

        return $message;
    }

    /**
     * Get the retry after value for the maintenance mode response.
     *
     * @return int|null
     */
    protected function getRetryAfter()
    {
        // Get retry after from config (in seconds)
        $retryAfter = config('app.maintenance.retry_after', 60);

        // Get retry after from settings if available
        try {
            if (app()->bound('settings')) {
                $settingsRetryAfter = app('settings')->get('maintenance.retry_after');
                if (!is_null($settingsRetryAfter)) {
                    $retryAfter = (int) $settingsRetryAfter;
                }
            }
        } catch (\Exception $e) {
            // If there's an error, just use the default value
        }

        return $retryAfter > 0 ? $retryAfter : null;
    }
}
