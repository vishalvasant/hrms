<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

if (!function_exists('setting')) {
    /**
     * Get / set the specified setting value.
     *
     * If an array is passed as the key, we will assume you want to set an array of values.
     *
     * @param array|string|null $key
     * @param mixed $default
     * @return mixed|\App\Providers\SettingsServiceProvider
     */
    function setting($key = null, $default = null)
    {
        $settings = app('settings');

        if (is_null($key)) {
            return $settings;
        }

        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $settings->set($k, $v);
            }
            return $settings;
        }

        return $settings->get($key, $default);
    }
}

if (!function_exists('user')) {
    /**
     * Get the authenticated user or a specific attribute from the authenticated user.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed|\App\Models\User|null
     */
    function user($key = null, $default = null)
    {
        $user = Auth::user();

        if (is_null($key)) {
            return $user;
        }

        return data_get($user, $key, $default);
    }
}

if (!function_exists('has_permission')) {
    /**
     * Check if the authenticated user has a specific permission.
     *
     * @param string $permission
     * @return bool
     */
    function has_permission(string $permission): bool
    {
        $user = user();
        
        if (!$user) {
            return false;
        }

        // Super admin has all permissions
        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasPermissionTo($permission);
    }
}

if (!function_exists('has_role')) {
    /**
     * Check if the authenticated user has a specific role.
     *
     * @param string|array $roles
     * @return bool
     */
    function has_role($roles): bool
    {
        $user = user();
        
        if (!$user) {
            return false;
        }

        // Super admin has all roles
        if ($user->isAdmin()) {
            return true;
        }

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        return $user->hasAnyRole($roles);
    }
}

if (!function_exists('format_date')) {
    /**
     * Format a date according to the application's date format.
     *
     * @param mixed $date
     * @param string $format
     * @return string
     */
    function format_date($date, string $format = null): string
    {
        if (is_null($date)) {
            return '';
        }

        if (!$date instanceof \Carbon\Carbon) {
            $date = \Carbon\Carbon::parse($date);
        }

        $format = $format ?? setting('company.date_format', 'd-m-Y');
        
        return $date->format($format);
    }
}

if (!function_exists('format_datetime')) {
    /**
     * Format a datetime according to the application's datetime format.
     *
     * @param mixed $datetime
     * @param string $format
     * @return string
     */
    function format_datetime($datetime, string $format = null): string
    {
        if (is_null($datetime)) {
            return '';
        }

        if (!$datetime instanceof \Carbon\Carbon) {
            $datetime = \Carbon\Carbon::parse($datetime);
        }

        $format = $format ?? setting('company.date_format', 'd-m-Y') . ' ' . setting('company.time_format', 'H:i');
        
        return $datetime->format($format);
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format a number as currency.
     *
     * @param float $amount
     * @param string $currency
     * @param int $decimals
     * @return string
     */
    function format_currency(float $amount, string $currency = null, int $decimals = 2): string
    {
        $currency = $currency ?? setting('company.currency', 'INR');
        $symbol = setting('company.currency_symbol', '₹');
        $thousandSeparator = in_array($currency, ['INR', 'IDR', 'JPY', 'KRW']) ? ',' : ',';
        $decimalSeparator = in_array($currency, ['INR', 'IDR', 'JPY', 'KRW']) ? '.' : '.';
        
        return $symbol . ' ' . number_format($amount, $decimals, $decimalSeparator, $thousandSeparator);
    }
}

if (!function_exists('generate_employee_id')) {
    /**
     * Generate a unique employee ID.
     *
     * @return string
     */
    function generate_employee_id(): string
    {
        $prefix = setting('employee.id_prefix', 'EMP');
        $length = (int) setting('employee.id_length', 5);
        
        do {
            $number = str_pad(mt_rand(1, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
            $employeeId = $prefix . $number;
            
            // Check if the ID already exists in the database
            $exists = \App\Models\Employee::where('employee_id', $employeeId)->exists();
        } while ($exists);
        
        return $employeeId;
    }
}

if (!function_exists('generate_random_password')) {
    /**
     * Generate a random password.
     *
     * @param int $length
     * @return string
     */
    function generate_random_password(int $length = 10): string
    {
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $special = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $all = $uppercase . $lowercase . $numbers . $special;
        $password = '';
        
        // Ensure at least one character from each set
        $password .= $uppercase[rand(0, strlen($uppercase) - 1)];
        $password .= $lowercase[rand(0, strlen($lowercase) - 1)];
        $password .= $numbers[rand(0, strlen($numbers) - 1)];
        $password .= $special[rand(0, strlen($special) - 1)];
        
        // Fill the rest of the password with random characters
        for ($i = 0; $i < $length - 4; $i++) {
            $password .= $all[rand(0, strlen($all) - 1)];
        }
        
        // Shuffle the password to make it more random
        return str_shuffle($password);
    }
}

if (!function_exists('is_working_day')) {
    /**
     * Check if a given date is a working day (not weekend or holiday).
     *
     * @param \Carbon\Carbon|string $date
     * @return bool
     */
    function is_working_day($date): bool
    {
        if (!$date instanceof \Carbon\Carbon) {
            $date = \Carbon\Carbon::parse($date);
        }
        
        // Check if it's a weekend
        $weekendDays = setting('attendance.weekend_days', ['saturday', 'sunday']);
        $dayOfWeek = strtolower($date->englishDayOfWeek);
        
        if (in_array($dayOfWeek, $weekendDays)) {
            return false;
        }
        
        // Check if it's a holiday
        $holidays = setting('attendance.holidays', []);
        $dateString = $date->format('Y-m-d');
        
        if (array_key_exists($dateString, $holidays)) {
            return false;
        }
        
        return true;
    }
}

if (!function_exists('calculate_working_days')) {
    /**
     * Calculate the number of working days between two dates.
     *
     * @param \Carbon\Carbon|string $startDate
     * @param \Carbon\Carbon|string $endDate
     * @return int
     */
    function calculate_working_days($startDate, $endDate): int
    {
        if (!$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate);
        }
        
        if (!$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate);
        }
        
        $days = 0;
        $current = $startDate->copy();
        
        while ($current->lte($endDate)) {
            if (is_working_day($current)) {
                $days++;
            }
            $current->addDay();
        }
        
        return $days;
    }
}

if (!function_exists('slugify')) {
    /**
     * Generate a URL-friendly slug from a string.
     *
     * @param string $text
     * @param string $divider
     * @return string
     */
    function slugify(string $text, string $divider = '-'): string
    {
        return Str::slug($text, $divider);
    }
}

if (!function_exists('truncate')) {
    /**
     * Truncate a string to a specified length and add an ellipsis if truncated.
     *
     * @param string $text
     * @param int $length
     * @param string $ending
     * @return string
     */
    function truncate(string $text, int $length = 100, string $ending = '...'): string
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        
        return rtrim(mb_substr($text, 0, $length)) . $ending;
    }
}
