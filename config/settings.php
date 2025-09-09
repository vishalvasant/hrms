<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Settings
    |--------------------------------------------------------------------------
    |
    | This file is for storing the configuration for various application
    | settings. These values will be loaded by the SettingsServiceProvider.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Company Information
    |--------------------------------------------------------------------------
    */
    'company' => [
        'name' => env('COMPANY_NAME', 'Shreeji HR'),
        'address' => env('COMPANY_ADDRESS', '123 Business St, City, Country'),
        'phone' => env('COMPANY_PHONE', '+1 234 567 8900'),
        'email' => env('COMPANY_EMAIL', 'info@shreejihr.com'),
        'website' => env('COMPANY_WEBSITE', 'https://shreejihr.com'),
        'logo' => env('COMPANY_LOGO', 'images/logo.png'),
        'favicon' => env('COMPANY_FAVICON', 'favicon.ico'),
        'timezone' => env('APP_TIMEZONE', 'UTC'),
        'currency' => env('CURRENCY', 'INR'),
        'currency_symbol' => env('CURRENCY_SYMBOL', '₹'),
        'date_format' => env('DATE_FORMAT', 'd-m-Y'),
        'time_format' => env('TIME_FORMAT', 'H:i'),
        'week_start' => env('WEEK_START', 'monday'), // monday, sunday
    ],

    /*
    |--------------------------------------------------------------------------
    | Employee Settings
    |--------------------------------------------------------------------------
    */
    'employee' => [
        'id_prefix' => env('EMPLOYEE_ID_PREFIX', 'EMP'),
        'id_length' => env('EMPLOYEE_ID_LENGTH', 5),
        'default_password' => env('EMPLOYEE_DEFAULT_PASSWORD', 'password'),
        'default_role' => env('EMPLOYEE_DEFAULT_ROLE', 'Employee'),
        'default_status' => env('EMPLOYEE_DEFAULT_STATUS', 'active'),
        'default_leave_days' => env('EMPLOYEE_DEFAULT_LEAVE_DAYS', 12),
        'default_probation_period' => env('EMPLOYEE_DEFAULT_PROBATION_PERIOD', 6), // months
    ],

    /*
    |--------------------------------------------------------------------------
    | Attendance Settings
    |--------------------------------------------------------------------------
    */
    'attendance' => [
        'check_in_time' => env('ATTENDANCE_CHECK_IN', '09:00'),
        'check_out_time' => env('ATTENDANCE_CHECK_OUT', '18:00'),
        'working_hours' => env('WORKING_HOURS', 8),
        'late_threshold' => env('LATE_THRESHOLD', 15), // minutes
        'early_leave_threshold' => env('EARLY_LEAVE_THRESHOLD', 30), // minutes
        'overtime_start_after' => env('OVERTIME_START_AFTER', 8), // hours
        'weekend_days' => explode(',', env('WEEKEND_DAYS', 'saturday,sunday')),
        'holidays' => [
            // Format: 'Y-m-d' => 'Holiday Name'
            // Example: '2023-01-01' => 'New Year\'s Day',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Leave Settings
    |--------------------------------------------------------------------------
    */
    'leave' => [
        'year_start' => env('LEAVE_YEAR_START', '01-04'), // Format: DD-MM
        'year_end' => env('LEAVE_YEAR_END', '31-03'), // Format: DD-MM
        'carry_forward' => env('LEAVE_CARRY_FORWARD', true),
        'max_carry_forward' => env('MAX_CARRY_FORWARD_DAYS', 5),
        'approval_required' => env('LEAVE_APPROVAL_REQUIRED', true),
        'allow_half_day' => env('ALLOW_HALF_DAY_LEAVE', true),
        'allow_encashment' => env('ALLOW_LEAVE_ENCASHMENT', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payroll Settings
    |--------------------------------------------------------------------------
    */
    'payroll' => [
        'payment_methods' => ['bank_transfer', 'cash', 'cheque', 'online'],
        'default_payment_method' => 'bank_transfer',
        'bank_name' => env('BANK_NAME', ''),
        'account_name' => env('BANK_ACCOUNT_NAME', ''),
        'account_number' => env('BANK_ACCOUNT_NUMBER', ''),
        'ifsc_code' => env('BANK_IFSC_CODE', ''),
        'branch' => env('BANK_BRANCH', ''),
        'tax_percentage' => env('TAX_PERCENTAGE', 10),
        'pf_percentage' => env('PF_PERCENTAGE', 12),
        'esi_percentage' => env('ESI_PERCENTAGE', 0.75),
        'professional_tax' => env('PROFESSIONAL_TAX', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'email' => [
            'enabled' => env('NOTIFICATION_EMAIL_ENABLED', true),
            'from_address' => env('MAIL_FROM_ADDRESS', 'noreply@shreejihr.com'),
            'from_name' => env('MAIL_FROM_NAME', 'Shreeji HR'),
        ],
        'sms' => [
            'enabled' => env('NOTIFICATION_SMS_ENABLED', false),
            'provider' => env('SMS_PROVIDER', 'twilio'), // twilio, msg91, etc.
            'from' => env('SMS_FROM', 'SHRJHR'),
        ],
        'push' => [
            'enabled' => env('NOTIFICATION_PUSH_ENABLED', true),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Settings
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'max_file_size' => env('MAX_UPLOAD_SIZE', 2048), // in KB
        'allowed_mimes' => [
            'jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
        ],
        'paths' => [
            'profile_photos' => 'uploads/profile-photos',
            'documents' => 'uploads/documents',
            'attachments' => 'uploads/attachments',
            'exports' => 'storage/exports',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup Settings
    |--------------------------------------------------------------------------
    */
    'backup' => [
        'enabled' => env('BACKUP_ENABLED', true),
        'frequency' => env('BACKUP_FREQUENCY', 'daily'), // daily, weekly, monthly
        'keep_backups' => env('BACKUP_KEEP', 7), // number of backups to keep
        'path' => env('BACKUP_PATH', 'backups'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('CACHE_ENABLED', true),
        'ttl' => env('CACHE_TTL', 60), // minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | API Settings
    |--------------------------------------------------------------------------
    */
    'api' => [
        'enabled' => env('API_ENABLED', true),
        'prefix' => env('API_PREFIX', 'api'),
        'version' => env('API_VERSION', 'v1'),
        'throttle' => [
            'enabled' => env('API_THROTTLE_ENABLED', true),
            'max_attempts' => env('API_THROTTLE_ATTEMPTS', 60),
            'decay_minutes' => env('API_THROTTLE_DECAY', 1),
        ],
        'cors' => [
            'enabled' => env('API_CORS_ENABLED', true),
            'paths' => ['api/*'],
            'allowed_methods' => ['*'],
            'allowed_origins' => ['*'],
            'allowed_headers' => ['*'],
            'exposed_headers' => [],
            'max_age' => 0,
            'supports_credentials' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode
    |--------------------------------------------------------------------------
    */
    'maintenance' => [
        'enabled' => env('MAINTENANCE_MODE', false),
        'allowed_ips' => explode(',', env('MAINTENANCE_ALLOWED_IPS', '')),
        'message' => 'We are currently performing maintenance. Please check back later.',
    ],
];
