<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Panel - Local Farm Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; }
        .sidebar-link.active { @apply bg-slate-800 text-white border-r-4 border-emerald-500; }
    </style>
</head>
<body class="antialiased">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 text-slate-400 flex flex-col hidden md:flex">
            <div class="p-6 border-b border-slate-800">
                <h1 class="text-white font-bold text-xl">LFC Admin</h1>
            </div>
            <nav class="flex-1 py-4">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span>📊</span> Dashboard
                </a>
                <a href="{{ route('admin.farmers') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.farmers*') ? 'active' : '' }}">
                    <span>👨‍🌾</span> Farmers
                </a>
                <a href="{{ route('admin.buyers') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.buyers*') ? 'active' : '' }}">
                    <span>🛍️</span> Buyers
                </a>
                <a href="{{ route('admin.orders') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.orders*') ? 'active' : '' }}">
                    <span>📦</span> Orders
                </a>
                <a href="{{ route('admin.payouts') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.payouts*') ? 'active' : '' }}">
                    <span>💰</span> Payouts
                </a>
                <a href="{{ route('admin.settings') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                    <span>⚙️</span> Settings
                </a>
                <a href="{{ route('admin.stock-images.index') }}" class="sidebar-link flex items-center gap-3 px-6 py-3 hover:bg-slate-800 hover:text-white transition-all {{ request()->routeIs('admin.stock-images*') ? 'active' : '' }}">
                    <span>🖼️</span> Stock Images
                </a>
            </nav>
            <div class="p-6 border-t border-slate-800">
                <a href="{{ route('logout') }}" class="text-red-400 hover:text-red-300 flex items-center gap-3">
                    <span>🚪</span> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col">
            <header class="bg-white border-b h-16 flex items-center justify-between px-8">
                <div class="text-slate-500 font-medium">
                    @yield('breadcrumb', 'Dashboard')
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-slate-400">🔔</span>
                    <div class="w-8 h-8 bg-slate-100 rounded-full flex items-center justify-center">A</div>
                    <span class="font-bold text-slate-700">{{ auth()->user()->name }}</span>
                </div>
            </header>

            <main class="p-8">
                @if(session('success'))
                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex justify-between items-center">
                        {{ session('success') }}
                        <button class="text-emerald-400 hover:text-emerald-600" onclick="this.parentElement.remove()">×</button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
