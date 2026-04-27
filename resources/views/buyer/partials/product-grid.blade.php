<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @foreach($products as $product)
        <div class="bg-white rounded-[32px] p-4 shadow-sm border border-gray-100 group hover:shadow-xl transition-all">
            <a href="{{ route('buyer.product.show', $product) }}" class="block relative h-40 rounded-[24px] overflow-hidden mb-4">
                <img src="{{ $product->stock_image_id ? Storage::url($product->stockImage->file_path) : Storage::url($product->image_path) }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                <div class="absolute top-2 right-2 bg-white/90 backdrop-blur px-3 py-1 rounded-full text-[10px] font-bold text-emerald-600 shadow-sm">
                    KES {{ number_format($product->price) }} / {{ $product->unit }}
                </div>
            </a>
            
            <div class="px-2">
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1">{{ $product->category }}</p>
                <h3 class="font-bold text-gray-900 truncate mb-1">{{ $product->name }}</h3>
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div class="flex items-center gap-2">
                        <div class="flex text-amber-400 text-[10px]">
                            @for($i=1; $i<=5; $i++)
                                <span>{{ $i <= $product->farmer->average_rating ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <span class="text-[10px] text-gray-400 font-medium truncate max-w-[80px]">{{ $product->farm?->farm_name ?? $product->farmer->name }}</span>
                    </div>
                    @if(isset($product->distance))
                        <span class="bg-emerald-50 text-emerald-700 text-[8px] px-2 py-0.5 rounded-full font-bold whitespace-nowrap">
                            📍 {{ number_format($product->distance, 1) }} km
                        </span>
                    @endif
                </div>

                <form action="{{ route('buyer.cart.add', $product) }}" method="POST" x-data="{ loading: false }" @submit.prevent="
                    loading = true;
                    fetch($el.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                        body: new FormData($el)
                    })
                    .then(r => r.json())
                    .then(data => {
                        $dispatch('cart-updated', data.cart_count);
                        loading = false;
                        // Toast logic...
                    })
                ">
                    @csrf
                    <button :disabled="loading" class="w-full bg-emerald-50 text-emerald-700 py-3 rounded-2xl font-bold text-xs hover:bg-emerald-600 hover:text-white transition-all disabled:opacity-50">
                        <span x-show="!loading">🛒 Add to Cart</span>
                        <span x-show="loading">Adding...</span>
                    </button>
                </form>
            </div>
        </div>
    @endforeach
</div>

@if($products instanceof \Illuminate\Pagination\LengthAwarePaginator || $products instanceof \Illuminate\Pagination\Paginator)
    <div class="mt-12">
        {{ $products->links() }}
    </div>
@endif
