<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Local Farm Connect') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f0f2f5; }
        .farmer-card { @apply bg-white rounded-[32px] shadow-xl p-8 border border-white/50 active:scale-95 transition-all; }
        .btn-large { @apply w-full py-5 rounded-[24px] font-bold text-lg shadow-lg active:scale-95 transition-all; }
    </style>
</head>
<body class="antialiased pb-24">
    <!-- Top Bar -->
    <header class="bg-white px-6 py-4 flex justify-between items-center sticky top-0 z-40 shadow-sm border-b border-gray-100">
        <div>
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">{{ __('farmer.dashboard.hello') }}</p>
            <h1 class="text-xl font-bold text-gray-900">{{ auth()->user()->name }}</h1>
        </div>
        <div class="flex items-center gap-4">
            <form action="{{ route('farmer.language') }}" method="POST" x-data>
                @csrf
                <select name="language" @change="$el.form.submit()" class="bg-gray-100 border-none rounded-full px-4 py-2 text-xs font-bold focus:ring-0">
                    <option value="en" {{ app()->getLocale() == 'en' ? 'selected' : '' }}>🇺🇸 EN</option>
                    <option value="sw" {{ app()->getLocale() == 'sw' ? 'selected' : '' }}>🇰🇪 SW</option>
                </select>
            </form>
            <a href="{{ route('logout') }}" class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center text-lg">🚪</a>
        </div>
    </header>

    <main class="p-6 max-w-lg mx-auto">
        @if(session('success'))
            <div class="bg-emerald-100 text-emerald-800 p-4 rounded-2xl mb-6 text-sm font-bold animate-bounce">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Support Button -->
    <div class="fixed bottom-6 left-6 right-6 max-w-lg mx-auto">
        <a href="tel:{{ \App\Models\Setting::get('support_phone', '254700000000') }}" class="flex items-center justify-center gap-3 bg-gray-900 text-white w-full py-5 rounded-[24px] font-bold shadow-2xl active:scale-95 transition-all">
            <span class="text-xl">📞</span>
            {{ __('farmer.dashboard.call_support') }}
        </a>
    </div>

    @stack('scripts')
</body>
</html>
