<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Local Farm Connect')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f9fafb; }
        .glass { background: rgba(255,255,255,0.8); backdrop-filter: blur(10px); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="antialiased" x-data="{ cartCount: {{ array_sum(array_column(session('cart', []), 'quantity')) }} }" @cart-updated.window="cartCount = $event.detail">
    <nav class="sticky top-0 z-50 glass border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <div class="flex items-center gap-2 group">
                    <span class="text-3xl group-hover:rotate-12 transition-transform">🌽</span>
                    <a href="{{ route('home') }}" class="text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-emerald-600 to-teal-600">
                        Local Farm Connect
                    </a>
                </div>
                
                <div class="flex items-center gap-6">
                    @auth
                        <a href="{{ route('buyer.cart.view') }}" class="relative p-2 text-gray-600 hover:scale-110 transition-transform">
                            <span class="text-2xl">🛒</span>
                            <span class="absolute top-0 right-0 bg-emerald-500 text-white text-[10px] rounded-full w-5 h-5 flex items-center justify-center font-bold border-2 border-white shadow-sm" x-text="cartCount">
                            </span>
                        </a>
                        <div x-data="{ open: false }" class="relative">
                            <button @click="open = !open" class="flex items-center gap-3 bg-gray-50 px-4 py-2 rounded-full border border-gray-100 hover:bg-white transition-all">
                                <div class="w-8 h-8 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-700 font-bold">
                                    {{ substr(auth()->user()->name, 0, 1) }}
                                </div>
                                <span class="font-bold text-gray-700 text-sm hidden md:block">{{ auth()->user()->name }}</span>
                                <span class="text-[10px] text-gray-400">▼</span>
                            </button>
                            <div x-show="open" @click.away="open = false" class="absolute right-0 mt-3 w-56 bg-white rounded-[24px] shadow-2xl border border-gray-100 py-3 overflow-hidden transform origin-top-right transition-all" x-transition:enter="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100">
                                @if(auth()->user()->role == 'admin')
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-6 py-3 hover:bg-emerald-50 font-bold text-sm text-gray-700">🛡️ Admin Panel</a>
                                @endif
                                @if(auth()->user()->role == 'farmer')
                                    <a href="{{ route('farmer.dashboard') }}" class="flex items-center gap-3 px-6 py-3 hover:bg-emerald-50 font-bold text-sm text-gray-700">🧑‍🌾 Farmer Dashboard</a>
                                @endif
                                @if(auth()->user()->role == 'buyer')
                                    <a href="{{ route('buyer.dashboard') }}" class="flex items-center gap-3 px-6 py-3 hover:bg-emerald-50 font-bold text-sm text-gray-700">🏡 Marketplace</a>
                                    <a href="{{ route('buyer.orders') }}" class="flex items-center gap-3 px-6 py-3 hover:bg-emerald-50 font-bold text-sm text-gray-700">📦 My Orders</a>
                                @endif
                                <a href="{{ route('inbox') }}" class="flex items-center gap-3 px-6 py-3 hover:bg-emerald-50 font-bold text-sm text-gray-700">💬 SMS Messages</a>
                                <hr class="my-2 border-gray-50">
                                <a href="{{ route('logout') }}" class="flex items-center gap-3 px-6 py-3 text-red-600 hover:bg-red-50 font-bold text-sm">🚪 Logout</a>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="font-bold text-gray-500 hover:text-emerald-600 transition-colors">Login</a>
                        <a href="{{ route('buyer.register') }}" class="bg-emerald-600 text-white px-6 py-3 rounded-2xl font-bold shadow-lg hover:bg-emerald-700 transition-all active:scale-95">Sign Up</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="min-h-screen">
        @if(session('success'))
            <div class="max-w-7xl mx-auto px-6 mt-6">
                <div class="bg-emerald-100 text-emerald-800 p-4 rounded-2xl font-bold text-sm flex items-center justify-between shadow-sm animate-pulse">
                    <span>✨ {{ session('success') }}</span>
                    <button @click="$el.parentElement.remove()">×</button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-gray-100 mt-20 py-20">
        <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-4 gap-12">
            <div class="col-span-2">
                <div class="flex items-center gap-2 mb-6">
                    <span class="text-3xl">🌽</span>
                    <span class="text-2xl font-bold text-gray-900">Local Farm Connect</span>
                </div>
                <p class="text-gray-400 max-w-sm leading-relaxed font-medium">Bridging the gap between Kenyan farmers and consumers. Fresh produce, fair prices, direct impact.</p>
            </div>
            <div>
                <h4 class="font-bold text-gray-900 mb-6 uppercase text-xs tracking-widest">Platform</h4>
                <div class="flex flex-col gap-4 text-sm font-bold text-gray-400">
                    <a href="{{ route('home') }}" class="hover:text-emerald-600 transition-colors">Marketplace</a>
                    <a href="{{ route('farmer.register') }}" class="hover:text-emerald-600 transition-colors">Become a Farmer</a>
                
                </div>
            </div>
            <div>
                <h4 class="font-bold text-gray-900 mb-6 uppercase text-xs tracking-widest">Support</h4>
                <div class="flex flex-col gap-4 text-sm font-bold text-gray-400">
                    <p>+254 795817341</p>
                  
                </div>
            </div>
        </div>
        <div class="max-w-7xl mx-auto px-6 mt-20 pt-8 border-t border-gray-50 text-center text-[10px] font-bold text-gray-300 uppercase tracking-widest">
            &copy; {{ date('Y') }} Local Farm Connect. Made for All Farmers .
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
