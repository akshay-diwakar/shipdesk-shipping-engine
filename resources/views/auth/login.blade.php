<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ShipDesk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="w-12 h-12 bg-gradient-to-tr from-blue-600 to-cyan-500 rounded-2xl flex items-center justify-center font-extrabold text-2xl text-white shadow-xl shadow-blue-500/30 mx-auto mb-4">
                S
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Sign in to ShipDesk</h1>
            <p class="text-sm text-slate-400 mt-1">Multi-Carrier Shipping Engine & FinTech Platform</p>
        </div>

        <!-- Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl">
            <!-- Demo Quick Login Buttons -->
            <div class="mb-6 p-3.5 bg-blue-500/10 border border-blue-500/20 rounded-xl">
                <div class="text-xs font-semibold text-blue-400 uppercase tracking-wider mb-2">⚡ Quick 1-Click Demo Login:</div>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('web.demo-login', 'seller') }}" class="flex items-center justify-center space-x-1.5 py-2 px-3 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold shadow transition">
                        <span>📦 Demo Seller</span>
                    </a>
                    <a href="{{ route('web.demo-login', 'admin') }}" class="flex items-center justify-center space-x-1.5 py-2 px-3 bg-amber-600 hover:bg-amber-500 text-white rounded-lg text-xs font-semibold shadow transition">
                        <span>👑 Demo Admin</span>
                    </a>
                </div>
            </div>

            <div class="relative flex items-center justify-center mb-6">
                <div class="border-t border-slate-800 w-full"></div>
                <span class="bg-slate-900 px-3 text-xs text-slate-500 uppercase tracking-wider font-semibold">Or with credentials</span>
            </div>

            <!-- Errors -->
            @if($errors->any())
            <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 rounded-xl text-xs text-red-400">
                {{ $errors->first() }}
            </div>
            @endif

            <form method="POST" action="{{ route('web.login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="seller@shipdesk.test"
                           class="w-full bg-slate-950 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-medium text-slate-300">Password</label>
                    </div>
                    <input type="password" name="password" required
                           placeholder="••••••••"
                           class="w-full bg-slate-950 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-950 border-slate-800 text-blue-600 focus:ring-0">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-blue-500/30 transition">
                    Sign In
                </button>
            </form>

            <div class="mt-6 text-center text-xs text-slate-400">
                Don't have an account? 
                <a href="{{ route('web.register') }}" class="text-blue-400 hover:text-blue-300 font-medium">Create a Seller Account</a>
            </div>
        </div>

        <div class="text-center mt-6">
            <a href="/" class="text-xs text-slate-500 hover:text-slate-400 transition">&larr; Back to ShipDesk Gateway</a>
        </div>
    </div>
</body>
</html>
