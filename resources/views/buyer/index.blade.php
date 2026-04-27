@extends('layouts.app')

@section('content')
<!-- Hero Section -->
<section class="relative bg-emerald-900 py-20 overflow-hidden">
    <div class="absolute inset-0 opacity-20">
        <img src="https://images.unsplash.com/photo-1500382017468-9049fee78a6c?auto=format&fit=crop&q=80&w=2000" class="w-full h-full object-cover">
    </div>
    <div class="max-w-7xl mx-auto px-4 relative z-10 text-center">
        <h1 class="text-4xl md:text-6xl font-bold text-white mb-6">
            Fresh from local farms<br>
            <span class="text-emerald-400">Direct to your kitchen.</span>
        </h1>
        <p class="text-emerald-100 text-lg mb-10 max-w-2xl mx-auto">
            Support local farmers in Kenya. Get organic, fresh products delivered to your doorstep via M-Pesa.
        </p>
        <div class="flex flex-col sm:flex-row justify-center gap-4">
            <a href="{{ route('buyer.dashboard') }}" class="bg-emerald-500 text-white px-8 py-4 rounded-2xl font-bold text-lg shadow-xl hover:bg-emerald-600 transition-all">
                Shop Fresh Products
            </a>
            <a href="{{ route('farmer.register') }}" class="bg-white/10 backdrop-blur-md text-white border border-white/20 px-8 py-4 rounded-2xl font-bold text-lg hover:bg-white/20 transition-all">
                Sell as a Farmer
            </a>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="text-2xl font-bold mb-10">Browse by Category</h2>
        <div class="grid grid-cols-3 md:grid-cols-6 gap-6">
            @php
                $categories = [
                    ['name' => 'Vegetables', 'icon' => '🥬'],
                    ['name' => 'Fruits', 'icon' => '🍎'],
                    ['name' => 'Dairy', 'icon' => '🥛'],
                    ['name' => 'Grains', 'icon' => '🌾'],
                    ['name' => 'Eggs', 'icon' => '🥚'],
                    ['name' => 'Meat', 'icon' => '🥩']
                ];
            @endphp
            @foreach($categories as $cat)
                <a href="/?category={{ $cat['name'] }}" class="flex flex-col items-center gap-3 p-6 rounded-2xl border border-gray-100 hover:border-emerald-200 hover:bg-emerald-50 transition-all">
                    <span class="text-4xl">{{ $cat['icon'] }}</span>
                    <span class="font-semibold text-gray-700">{{ $cat['name'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="py-16 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex justify-between items-end mb-10">
            <div>
                <h2 class="text-3xl font-bold">Featured Today</h2>
                <p class="text-gray-500">Handpicked fresh items from our approved farmers</p>
            </div>
            <a href="{{ route('buyer.dashboard') }}" class="text-emerald-600 font-bold hover:underline">View all →</a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            @foreach($featuredProducts as $product)
                <div class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all border border-gray-100 group">
                    <div class="h-48 overflow-hidden relative">
                        <img src="{{ Storage::url($product->image_path) }}" class="w-full h-full object-cover group-hover:scale-110 transition-duration-500">
                        <div class="absolute top-4 right-4 bg-white/90 backdrop-blur px-3 py-1 rounded-full text-xs font-bold text-emerald-700">
                            {{ $product->category }}
                        </div>
                    </div>
                    <div class="p-5">
                        <p class="text-xs text-gray-400 font-medium mb-1">{{ $product->farmer->name }}</p>
                        <h3 class="font-bold text-gray-900 mb-2 truncate">{{ $product->name }}</h3>
                        <div class="flex justify-between items-center">
                            <span class="text-emerald-600 font-bold text-lg">KES {{ $product->price }} <small class="text-gray-400 font-normal">/ {{ $product->unit }}</small></span>
                            <form action="{{ route('cart.add', $product) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-emerald-100 text-emerald-700 p-2 rounded-xl hover:bg-emerald-600 hover:text-white transition-all">
                                    ＋
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
