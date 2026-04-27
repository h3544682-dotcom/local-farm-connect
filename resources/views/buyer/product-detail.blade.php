@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-6 py-12" x-data="{ quantity: 1, price: {{ $product->price }} }">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-16">
        <!-- Image Section -->
        <div class="relative rounded-[48px] overflow-hidden shadow-2xl bg-white aspect-square">
            <img src="{{ $product->stock_image_id ? Storage::url($product->stockImage->file_path) : Storage::url($product->image_path) }}" class="w-full h-full object-cover">
            @if($product->voice_path)
                <div class="absolute bottom-8 left-8 right-8 bg-white/80 backdrop-blur-xl p-6 rounded-[32px] shadow-lg border border-white/50">
                    <p class="text-[10px] font-bold text-emerald-800 uppercase mb-3 tracking-widest">Listen to Farmer's Description</p>
                    <audio controls class="w-full h-10">
                        <source src="{{ Storage::url($product->voice_path) }}" type="audio/mpeg">
                    </audio>
                </div>
            @endif
        </div>

        <!-- Details Section -->
        <div class="flex flex-col">
            <nav class="flex gap-2 text-xs font-bold uppercase tracking-widest text-gray-400 mb-6">
                <a href="{{ route('buyer.dashboard') }}" class="hover:text-emerald-600 transition-colors">Marketplace</a>
                <span>/</span>
                <span class="text-emerald-600">{{ $product->category }}</span>
            </nav>

            <h1 class="text-5xl font-bold text-gray-900 mb-4">{{ $product->name }}</h1>
            
            <div class="flex items-center gap-4 mb-8">
                <div class="flex text-amber-400 text-lg">
                    @for($i=1; $i<=5; $i++)
                        <span>{{ $i <= $product->farmer->average_rating ? '★' : '☆' }}</span>
                    @endfor
                </div>
                <button class="text-sm font-bold text-gray-500 hover:text-emerald-600 transition-colors">
                    {{ $product->farmer->name }} · {{ $product->farmer->location }}
                </button>
            </div>

            <p class="text-gray-500 text-lg leading-relaxed mb-10">
                {{ $product->description ?: 'Freshly harvested ' . strtolower($product->name) . ' from ' . $product->farmer->name . '\'s farm. Quality guaranteed and grown with care.' }}
            </p>

            <div class="bg-gray-50 rounded-[40px] p-8 mb-10 border border-gray-100">
                <div class="flex justify-between items-end mb-8">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase mb-1">Price per {{ $product->unit }}</p>
                        <p class="text-4xl font-bold text-emerald-600">KES {{ number_format($product->price) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-bold text-gray-400 uppercase mb-1">Total</p>
                        <p class="text-4xl font-bold text-gray-900" x-text="'KES ' + (price * quantity).toLocaleString()">KES 0</p>
                    </div>
                </div>

                <div class="flex items-center gap-6">
                    <div class="flex items-center bg-white rounded-2xl border border-gray-200 p-1">
                        <button @click="if(quantity > 1) quantity--" class="w-12 h-12 flex items-center justify-center text-2xl font-bold text-gray-400 hover:text-emerald-600 transition-colors">-</button>
                        <input type="number" x-model="quantity" class="w-16 text-center bg-transparent border-none focus:ring-0 font-bold text-xl" readonly>
                        <button @click="quantity++" class="w-12 h-12 flex items-center justify-center text-2xl font-bold text-gray-400 hover:text-emerald-600 transition-colors">+</button>
                    </div>
                    <div class="flex gap-2">
                        <button @click="quantity = 2" class="px-4 py-2 bg-white rounded-xl text-xs font-bold border border-gray-200 hover:border-emerald-500 transition-all">2 {{ $product->unit }}</button>
                        <button @click="quantity = 5" class="px-4 py-2 bg-white rounded-xl text-xs font-bold border border-gray-200 hover:border-emerald-500 transition-all">5 {{ $product->unit }}</button>
                    </div>
                </div>
            </div>

            <div class="flex gap-4">
                <form action="{{ route('buyer.cart.add', $product) }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="quantity" :value="quantity">
                    <button type="submit" class="w-full bg-emerald-600 text-white py-6 rounded-3xl font-bold text-xl shadow-xl hover:bg-emerald-700 active:scale-95 transition-all">
                        🛒 Add to Cart
                    </button>
                </form>
                <form action="{{ route('buyer.cart.add', $product) }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="quantity" :value="quantity">
                    <input type="hidden" name="redirect" value="checkout">
                    <button type="submit" class="w-full bg-slate-900 text-white py-6 rounded-3xl font-bold text-xl shadow-xl hover:bg-black active:scale-95 transition-all">
                        Buy Now
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    @if($relatedProducts->count() > 0)
        <div class="mt-24">
            <h2 class="text-3xl font-bold mb-10">More from {{ $product->farmer->name }}</h2>
            @include('buyer.partials.product-grid', ['products' => $relatedProducts])
        </div>
    @endif
</div>
@endsection
