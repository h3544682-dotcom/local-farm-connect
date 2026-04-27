@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-6 py-12" x-data="cartManager()">
    <h1 class="text-4xl font-bold mb-10">Your Shopping Cart</h1>

    @if(empty($cart))
        <div class="bg-white rounded-[40px] p-20 text-center shadow-sm border border-gray-100">
            <span class="text-6xl block mb-6">🛒</span>
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Your cart is empty</h2>
            <p class="text-gray-500 mb-10">Looks like you haven't added anything yet.</p>
            <a href="{{ route('buyer.dashboard') }}" class="inline-block bg-emerald-600 text-white px-10 py-5 rounded-3xl font-bold text-lg shadow-xl hover:bg-emerald-700 active:scale-95 transition-all">Start Shopping</a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Items List -->
            <div class="lg:col-span-2 space-y-6">
                @foreach($cart as $id => $item)
                    <div class="bg-white rounded-[32px] p-6 shadow-sm border border-gray-100 flex items-center gap-6 relative group">
                        <div class="w-24 h-24 rounded-2xl overflow-hidden shadow-sm flex-shrink-0">
                            <img src="{{ isset($item['image']) ? Storage::url($item['image']) : '' }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">{{ $item['farmer_name'] ?? 'Farmer' }}</p>
                            <h3 class="font-bold text-gray-900 truncate">{{ $item['name'] ?? 'Product' }}</h3>
                            <p class="text-sm font-medium text-emerald-600">KES {{ number_format($item['price'] ?? 0) }} / {{ $item['unit'] ?? 'kg' }}</p>
                        </div>
                        <div class="flex items-center bg-gray-50 rounded-xl border border-gray-100 p-1">
                            <button @click="updateQty({{ $id }}, -1)" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-emerald-600">-</button>
                            <input type="number" value="{{ $item['quantity'] }}" id="qty-{{ $id }}" class="w-10 text-center bg-transparent border-none focus:ring-0 font-bold text-sm" readonly>
                            <button @click="updateQty({{ $id }}, 1)" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-emerald-600">+</button>
                        </div>
                        <div class="text-right min-w-[100px]">
                            <p class="font-bold text-gray-900" id="subtotal-{{ $id }}">KES {{ number_format($item['price'] * $item['quantity']) }}</p>
                        </div>
                        <form action="{{ route('buyer.cart.remove', $id) }}" method="POST" class="absolute -top-2 -right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            @csrf
                            <button class="w-8 h-8 bg-red-50 text-red-500 rounded-full flex items-center justify-center shadow-sm border border-red-100">×</button>
                        </form>
                    </div>
                @endforeach
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-[40px] p-8 shadow-xl border border-gray-100 sticky top-24">
                    <h3 class="text-2xl font-bold mb-8">Order Summary</h3>
                    
                    <div class="space-y-4 mb-8">
                        <div class="flex justify-between text-gray-500 font-medium">
                            <span>Subtotal</span>
                            <span id="total-subtotal">KES {{ number_format($subtotal) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-500 font-medium">
                            <span>Delivery Fee</span>
                            <span>KES {{ number_format($deliveryFee) }}</span>
                        </div>
                        <hr class="border-gray-100 my-4">
                        <div class="flex justify-between text-2xl font-bold text-gray-900">
                            <span>Total</span>
                            <span id="grand-total">KES {{ number_format($subtotal + $deliveryFee) }}</span>
                        </div>
                    </div>

                    <a href="{{ route('buyer.checkout') }}" class="block w-full bg-emerald-600 text-white py-5 rounded-[24px] font-bold text-center text-xl shadow-xl hover:bg-emerald-700 active:scale-95 transition-all">
                        Proceed to Checkout
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
function cartManager() {
    return {
        updateQty(id, delta) {
            const input = document.getElementById(`qty-${id}`);
            let newQty = parseInt(input.value) + delta;
            if (newQty < 1) return;
            
            input.value = newQty;
            
            fetch(`{{ url('/buyer/cart/update') }}/${id}`, {
                method: 'POST',
                headers: { 
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ quantity: newQty })
            })
            .then(r => r.json())
            .then(data => {
                document.getElementById(`subtotal-${id}`).innerText = 'KES ' + data.item_subtotal;
                document.getElementById('total-subtotal').innerText = 'KES ' + data.total_subtotal;
                document.getElementById('grand-total').innerText = 'KES ' + data.total;
            });
        }
    }
}
</script>
@endpush
@endsection
