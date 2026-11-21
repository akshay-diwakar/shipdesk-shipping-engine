<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | ShipDesk</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Razorpay Checkout -->
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        [x-cloak] { display: none !important; }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex flex-col antialiased">
    <!-- Navbar -->
    <nav class="bg-slate-950/80 backdrop-blur-md border-b border-slate-800 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Left: Logo & Nav Links -->
                <div class="flex items-center space-x-8">
                    <a href="{{ route('web.dashboard') }}" class="flex items-center space-x-3">
                        <div class="w-9 h-9 bg-gradient-to-tr from-blue-600 to-cyan-500 rounded-xl flex items-center justify-center font-bold text-white shadow-lg shadow-blue-500/25">
                            S
                        </div>
                        <span class="font-bold text-xl tracking-tight text-white">ShipDesk</span>
                    </a>
                    
                    <div class="hidden md:flex items-center space-x-1">
                        <a href="{{ route('web.dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('web.dashboard') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('web.rates') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('web.rates*') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                            Rate Calculator
                        </a>
                        <a href="{{ route('web.shipments.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('web.shipments.index') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                            Shipments
                        </a>
                        <a href="{{ route('web.shipments.create') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('web.shipments.create') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                            + Book Shipment
                        </a>
                        <a href="{{ route('web.wallet') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('web.wallet*') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                            Wallet
                        </a>
                        @if(Auth::user()->isAdmin())
                        <a href="{{ route('web.admin.sellers') }}" class="px-3 py-2 rounded-lg text-sm font-medium text-amber-400 hover:bg-amber-400/10 transition">
                            Admin Sellers
                        </a>
                        @endif
                    </div>
                </div>

                <!-- Right: Wallet Balance & User Menu -->
                <div class="flex items-center space-x-4">
                    <!-- Wallet Badge -->
                    <a href="{{ route('web.wallet') }}" class="flex items-center space-x-2 bg-slate-900 border border-slate-700/80 hover:border-blue-500/50 px-3.5 py-1.5 rounded-full transition group">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-xs text-slate-400">Wallet:</span>
                        <span class="text-sm font-bold font-mono text-emerald-400">
                            ₹{{ number_format(Auth::user()->wallet?->balance ?? 0, 2) }}
                        </span>
                        <span class="text-xs bg-blue-500/20 text-blue-400 group-hover:bg-blue-500 group-hover:text-white px-2 py-0.5 rounded-full font-medium transition">
                            + Add
                        </span>
                    </a>

                    <!-- User Dropdown / Logout -->
                    <div class="flex items-center space-x-3 border-l border-slate-800 pl-4">
                        <div class="text-right hidden sm:block">
                            <div class="text-sm font-medium text-white">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-slate-400 uppercase tracking-wider">{{ Auth::user()->role }}</div>
                        </div>
                        <form method="POST" action="{{ route('web.logout') }}">
                            @csrf
                            <button type="submit" title="Logout" class="p-2 text-slate-400 hover:text-red-400 hover:bg-slate-800/80 rounded-lg transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
        @if(session('success'))
        <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 px-4 py-3 rounded-xl flex items-center justify-between shadow-lg">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200 text-lg">&times;</button>
        </div>
        @endif

        @if(session('error') || $errors->any())
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl shadow-lg mt-2">
            <div class="flex items-start justify-between">
                <div class="flex items-start space-x-3">
                    <svg class="w-5 h-5 text-red-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div class="text-sm">
                        @if(session('error'))
                            <p class="font-medium">{{ session('error') }}</p>
                        @endif
                        @if($errors->any())
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-red-400 hover:text-red-200 text-lg">&times;</button>
            </div>
        </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>ShipDesk Multi-Carrier Shipping Engine & FinTech Ledger</div>
            <div class="flex items-center space-x-4">
                <a href="/docs" target="_blank" class="hover:text-blue-400 transition">API Docs</a>
                <span>•</span>
                <a href="/docs.postman" class="hover:text-blue-400 transition">Postman Spec</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
