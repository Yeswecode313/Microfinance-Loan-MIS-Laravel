<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | Microfinance Loan MIS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .nav-link { @apply px-3 py-2 rounded-md text-sm font-medium text-white hover:bg-white hover:bg-opacity-10; }
        .nav-link.active { @apply bg-white bg-opacity-20; }
        h1, h2, h3 { color: #1e3a5f; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <header class="text-white shadow" style="background-color: #1e3a5f;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <a href="{{ route('dashboard') }}" class="text-lg font-bold">Microfinance Loan MIS</a>
                    <span class="ml-3 text-xs text-blue-200 hidden md:inline">Branch MIS &amp; Member Management</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm">{{ auth()->user()->name ?? '' }} ({{ auth()->user()->role ?? '' }})</span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-sm underline hover:text-blue-200">Logout</button>
                    </form>
                </div>
            </div>
            <nav class="flex flex-wrap gap-1 pb-3">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('members.index') }}" class="nav-link {{ request()->routeIs('members.*') ? 'active' : '' }}">Members &amp; Savings</a>
                <a href="{{ route('loans.index') }}" class="nav-link {{ request()->routeIs('loans.*') ? 'active' : '' }}">Loans</a>
                <a href="{{ route('collection-sheets.index') }}" class="nav-link {{ request()->routeIs('collection-sheets.*') ? 'active' : '' }}">Collections</a>
                <a href="{{ route('head-office.dashboard') }}" class="nav-link {{ request()->routeIs('head-office.*') ? 'active' : '' }}">Branch MIS</a>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">Reports</a>
                <a href="{{ route('ledger.index') }}" class="nav-link {{ request()->routeIs('ledger.*') ? 'active' : '' }}">Ledger</a>
                @if(in_array(auth()->user()->role ?? '', ['admin', 'auditor']))
                    <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">Audit Log</a>
                @endif
                @if((auth()->user()->role ?? '') === 'admin')
                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">Users</a>
                @endif
            </nav>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="bg-white border-t py-4">
        <div class="max-w-7xl mx-auto px-4 text-sm text-gray-500 text-center">
            Microfinance Loan MIS &mdash; Branch MIS &amp; Member, Group &amp; Savings Management
        </div>
    </footer>
</body>
</html>
