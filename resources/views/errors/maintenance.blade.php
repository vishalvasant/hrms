<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @if(isset($retryAfter))
        <meta http-equiv="refresh" content="{{ $retryAfter }}">
    @endif

    <title>{{ config('app.name', 'Laravel') }} - Maintenance Mode</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    <style>
        html, body {
            background-color: #f8fafc;
            color: #2d3748;
            font-family: 'Nunito', sans-serif;
            font-weight: 100;
            height: 100vh;
            margin: 0;
        }

        .full-height {
            height: 100vh;
        }

        .flex-center {
            align-items: center;
            display: flex;
            justify-content: center;
        }

        .position-ref {
            position: relative;
        }

        .content {
            text-align: center;
            max-width: 600px;
            padding: 2rem;
        }

        .title {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: #2d3748;
        }

        .message {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            line-height: 1.6;
            color: #4a5568;
        }

        .logo {
            margin-bottom: 2rem;
            max-width: 200px;
            height: auto;
        }

        .maintenance-icon {
            font-size: 5rem;
            margin-bottom: 1.5rem;
            color: #e2e8f0;
        }

        .retry-message {
            margin-top: 2rem;
            font-size: 0.875rem;
            color: #718096;
        }

        .admin-login {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }

        .btn {
            display: inline-block;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            user-select: none;
            border: 1px solid transparent;
            padding: 0.5rem 1rem;
            font-size: 1rem;
            line-height: 1.5;
            border-radius: 0.25rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            text-decoration: none;
        }

        .btn-primary {
            color: #fff;
            background-color: #4f46e5;
            border-color: #4f46e5;
        }

        .btn-primary:hover {
            background-color: #4338ca;
            border-color: #4338ca;
        }

        .btn-outline-primary {
            color: #4f46e5;
            background-color: transparent;
            background-image: none;
            border-color: #4f46e5;
        }

        .btn-outline-primary:hover {
            color: #fff;
            background-color: #4f46e5;
            border-color: #4f46e5;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background-color: #1a202c;
                color: #e2e8f0;
            }

            .title {
                color: #e2e8f0;
            }

            .message {
                color: #cbd5e0;
            }

            .admin-login {
                border-top-color: #4a5568;
            }

            .btn-outline-primary {
                color: #818cf8;
                border-color: #818cf8;
            }

            .btn-outline-primary:hover {
                color: #1a202c;
                background-color: #818cf8;
                border-color: #818cf8;
            }
        }
    </style>
</head>
<body>
    <div class="flex-center position-ref full-height">
        <div class="content">
            <!-- Logo -->
            @if(file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name') }}" class="logo">
            @else
                <div class="maintenance-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            @endif

            <h1 class="title">We'll be back soon!</h1>
            
            <div class="message">
                {{ $message ?? 'Our application is currently undergoing scheduled maintenance. We apologize for the inconvenience. Please check back later.' }}
            </div>

            @if(isset($retryAfter))
                <div class="retry-message">
                    This page will automatically refresh in <span id="countdown">{{ ceil($retryAfter / 60) }}</span> minutes.
                </div>

                <script>
                    // Countdown timer
                    var timeLeft = {{ $retryAfter }};
                    var countdownElement = document.getElementById('countdown');
                    
                    var countdown = setInterval(function() {
                        timeLeft--;
                        
                        if (timeLeft <= 0) {
                            clearInterval(countdown);
                            window.location.reload();
                        } else {
                            var minutes = Math.ceil(timeLeft / 60);
                            countdownElement.textContent = minutes;
                        }
                    }, 1000);
                </script>
            @endif

            @if(auth()->check() && (auth()->user()->hasRole('Admin') || auth()->user()->can('bypass maintenance mode')))
                <div class="admin-login">
                    <p>You are logged in as an administrator and can bypass maintenance mode.</p>
                    <a href="{{ url('/') }}" class="btn btn-primary">Continue to Application</a>
                </div>
            @elseif(!auth()->check() && app('router')->has('login'))
                <div class="admin-login">
                    <p>Administrators can log in to bypass maintenance mode.</p>
                    <a href="{{ route('login') }}" class="btn btn-outline-primary">Admin Login</a>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
