<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Login') | Microfinance Loan MIS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold" style="color: #1e3a5f;">Microfinance Loan MIS</h1>
            <p class="text-sm text-gray-600 mt-1">Branch MIS &amp; Member Management</p>
        </div>
        <div class="bg-white shadow rounded-lg px-8 py-8">
            @include('partials.flash')
            @yield('content')
        </div>
        <p class="text-center text-xs text-gray-500 mt-4">Sample data for demonstration</p>
    </div>
</body>
</html>
