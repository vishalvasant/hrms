<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Authentication Features
    |--------------------------------------------------------------------------
    |
    | These options control various authentication features of the application.
    |
    */
    
    'features' => [
        // Allow user registration
        'registration' => env('ALLOW_REGISTRATION', false),
        
        // Email verification
        'email_verification' => env('EMAIL_VERIFICATION', false),
        
        // Password reset
        'reset_passwords' => env('RESET_PASSWORDS', true),
        
        // Two-factor authentication
        'two_factor_auth' => env('TWO_FACTOR_AUTH', false),
        
        // Remember me
        'remember_me' => env('REMEMBER_ME', true),
        
        // Username login
        'username_login' => env('USERNAME_LOGIN', false),
        
        // Login throttling (max attempts, decay minutes)
        'throttle' => [
            'max_attempts' => env('LOGIN_THROTTLE_MAX_ATTEMPTS', 5),
            'decay_minutes' => env('LOGIN_THROTTLE_DECAY_MINUTES', 1),
        ],
        
        // Session configuration
        'session' => [
            'lifetime' => env('SESSION_LIFETIME', 120),
            'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        
        'api' => [
            'driver' => 'sanctum',
            'provider' => 'users',
            'hash' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],
        
        // Uncomment to use database provider instead of Eloquent
        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of password resets
    | that are handled by your application. You may configure the default
    | password reset options, including the table used for the tokens,
    | the number of hours that the reset token should be considered valid,
    | and the broker that should be used for password resets.
    |
    */
    
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => env('PASSWORD_RESET_EXPIRE', 60), // minutes
            'throttle' => env('PASSWORD_RESET_THROTTLE', 60), // seconds
        ],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the amount of seconds before a password confirmation
    | times out and the user is prompted to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */
    
    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800), // seconds (3 hours)
    
    /*
    |--------------------------------------------------------------------------
    | Authentication Logging
    |--------------------------------------------------------------------------
    |
    | Here you may configure the logging of authentication attempts and other
    | authentication related events. You can enable or disable logging
    | for these events as needed.
    |
    */
    
    'logging' => [
        'enabled' => env('AUTH_LOGGING_ENABLED', true),
        'channel' => env('AUTH_LOGGING_CHANNEL', 'stack'),
        'level' => env('AUTH_LOGGING_LEVEL', 'info'),
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Authentication Lockout
    |--------------------------------------------------------------------------
    |
    | Here you may configure the user lockout settings for your application.
    | You may specify the number of login attempts before a user is locked out
    | and the number of minutes they are locked out for.
    |
    */
    
    'lockout' => [
        'enabled' => env('AUTH_LOCKOUT_ENABLED', true),
        'max_attempts' => env('AUTH_LOCKOUT_ATTEMPTS', 5),
        'decay_minutes' => env('AUTH_LOCKOUT_DECAY_MINUTES', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
