<!DOCTYPE html>
<html>
<head>
    <title>Asset Test</title>
    <link rel="stylesheet" href="{{ url('/build/assets/app-C7NydqTG.css') }}">
</head>
<body>
    <h1>Asset Loading Test</h1>
    <p>If you see styled text and a success message below, assets are loading correctly.</p>
    
    <div class="p-6 bg-green-100 text-green-800 rounded-lg">
        Success! Your assets are loading correctly.
    </div>
    
    <div class="mt-6 p-4 bg-gray-100">
        <h2 class="text-lg font-semibold mb-2">Debug Information:</h2>
        <p>CSS Path: {{ url('/build/assets/app-C7NydqTG.css') }}</p>
        <p>JS Path: {{ url('/build/assets/app-CO1jSsZ9.js') }}</p>
        <p>Current URL: {{ url()->current() }}</p>
        <p>Asset URL: {{ asset('build/assets/app-C7NydqTG.css') }}</p>
    </div>
    
    <script src="{{ url('/build/assets/app-CO1jSsZ9.js') }}"></script>
</body>
</html>
