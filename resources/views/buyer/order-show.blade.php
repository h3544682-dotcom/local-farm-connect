@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-6 py-12" x-data="orderTracker('{{ $order->status }}')">
    <div class="flex justify-between items-start mb-12">
        <div>
            <nav class="flex gap-2 text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-2">
                <a href="{{ route('buyer.orders') }}">My Orders</a>
                <span>/</span>
                <span class="text-emerald-600">Order #{{ $order->id }}</span>
            </nav>
            <h1 class="text-4xl font-bold text-gray-900">Order Tracking</h1>
        </div>
        <div class="text-right">
            <span class="inline-block px-4 py-2 rounded-full font-bold text-xs uppercase tracking-widest {{ 
                in_array($order->status, ['paid', 'accepted', 'delivered', 'completed']) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'
            }}" x-text="statusText">
                {{ strtoupper(str_replace('_', ' ', $order->status)) }}
            </span>
            <p class="text-[10px] text-gray-400 font-bold uppercase mt-2 tracking-widest">{{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
    </div>

    <!-- Status Timeline -->
    <div class="bg-white rounded-[40px] p-10 shadow-sm border border-gray-100 mb-8">
        <div class="relative flex justify-between">
            <!-- Progress Line -->
            <div class="absolute top-5 left-0 w-full h-1 bg-gray-100 -z-0">
                <div class="h-full bg-emerald-500 transition-all duration-1000" :style="'width: ' + progressPercent + '%'"></div>
            </div>

            @foreach(['pending_payment' => '🛒', 'paid' => '💰', 'accepted' => '👨‍🌾', 'delivered' => '🚚', 'completed' => '✅'] as $s => $icon)
                <div class="relative z-10 flex flex-col items-center gap-3">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center text-xl transition-all duration-500 border-4 border-white shadow-md"
                        :class="isStepComplete('{{ $s }}') ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-400'">
                        {{ $icon }}
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider" :class="isStepComplete('{{ $s }}') ? 'text-emerald-600' : 'text-gray-400'">
                        {{ str_replace('_', ' ', $s) }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Payment Polling State -->
    <template x-if="status === 'pending_payment'">
        <div class="bg-amber-50 border border-amber-100 p-8 rounded-[32px] text-center mb-8">
            <div class="animate-spin h-10 w-10 border-4 border-amber-500 border-t-transparent rounded-full mx-auto mb-6"></div>
            <h3 class="text-xl font-bold text-amber-900 mb-2">Waiting for M-Pesa PIN...</h3>
            <p class="text-amber-700 text-sm">Please check your phone and enter your PIN to complete the order.</p>
        </div>
    </template>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Main Details -->
        <div class="md:col-span-2 space-y-8">
            <!-- Farmer Info -->
            <div class="bg-white rounded-[32px] p-8 shadow-sm border border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-6">
                    <div class="w-16 h-16 bg-emerald-100 rounded-2xl flex items-center justify-center text-3xl">🧑‍🌾</div>
                    <div>
                        <p class="text-[10px] text-gray-400 font-bold uppercase mb-1">Your Farmer</p>
                        <h4 class="font-bold text-gray-900 text-xl">{{ $order->farmer->name }}</h4>
                    </div>
                </div>
                <a href="tel:{{ $order->farmer->phone }}" class="bg-gray-900 text-white px-6 py-3 rounded-2xl font-bold text-sm shadow-lg active:scale-95 transition-all">📞 Call Farmer</a>
            </div>

            <!-- Order Items -->
            <div class="bg-white rounded-[32px] p-8 shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold mb-6">Order Items</h3>
                <div class="space-y-4">
                    @foreach($order->items as $item)
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl overflow-hidden bg-gray-50">
                                    <img src="{{ Storage::url($item->product->image_path) }}" class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900 text-sm">{{ $item->product->name }}</p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase">{{ $item->quantity }}x @ KES {{ number_format($item->unit_price) }}</p>
                                </div>
                            </div>
                            <p class="font-bold text-gray-900">KES {{ number_format($item->subtotal) }}</p>
                        </div>
                    @endforeach
                </div>
                <hr class="my-6 border-gray-100">
                <div class="space-y-2">
                    <div class="flex justify-between text-sm text-gray-500">
                        <span>Delivery ({{ $order->delivery_method }})</span>
                        <span>KES {{ number_format($order->delivery_fee) }}</span>
                    </div>
                    <div class="flex justify-between text-xl font-bold text-gray-900">
                        <span>Total Amount</span>
                        <span>KES {{ number_format($order->total_amount) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar / Action Area -->
        <div class="md:col-span-1 space-y-8">
            <!-- Delivery Info -->
            @if($order->delivery_address)
                <div class="bg-white rounded-[32px] p-8 shadow-sm border border-gray-100">
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">📍 Delivery To</h3>
                    <p class="text-sm font-medium text-gray-700 leading-relaxed">{{ $order->delivery_address }}</p>
                </div>
            @endif

            <!-- Rating Area -->
            <template x-if="status === 'completed'">
                <div class="bg-emerald-50 border border-emerald-100 p-8 rounded-[32px]">
                    <h3 class="text-lg font-bold text-emerald-900 mb-4">Rate your Farmer</h3>
                    <form action="{{ route('buyer.order.rate', $order) }}" method="POST">
                        @csrf
                        <div class="flex gap-2 mb-6">
                            @foreach([1,2,3,4,5] as $star)
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $star }}" class="sr-only" x-model="userRating">
                                    <span class="text-3xl" :class="userRating >= {{ $star }} ? 'text-amber-400' : 'text-gray-300'">★</span>
                                </label>
                            @endforeach
                        </div>
                        <textarea name="comment" placeholder="Any comments?" class="w-full p-4 rounded-2xl bg-white border-none text-sm mb-4 min-h-[80px]"></textarea>
                        <button class="w-full bg-emerald-600 text-white py-3 rounded-2xl font-bold text-xs shadow-lg">Submit Review</button>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>

@push('scripts')
<script>
function orderTracker(initialStatus) {
    return {
        status: initialStatus,
        userRating: 5,
        statusOrder: ['pending_payment', 'paid', 'accepted', 'delivered', 'completed'],
        
        get progressPercent() {
            let index = this.statusOrder.indexOf(this.status);
            return (index / (this.statusOrder.length - 1)) * 100;
        },

        get statusText() {
            return this.status.replace(/_/g, ' ').toUpperCase();
        },

        isStepComplete(step) {
            return this.statusOrder.indexOf(this.status) >= this.statusOrder.indexOf(step);
        },

        init() {
            if (this.status === 'pending_payment') {
                this.pollStatus();
            }
        },

        pollStatus() {
            const interval = setInterval(() => {
                fetch(`/api/order/{{ $order->id }}/status`)
                .then(r => r.json())
                .then(data => {
                    if (data.status !== this.status) {
                        this.status = data.status;
                        if (this.status === 'paid') {
                            clearInterval(interval);
                            window.location.reload();
                        }
                        if (this.status === 'payment_failed') {
                            clearInterval(interval);
                            alert('Payment failed. Please try again or contact support.');
                            window.location.reload();
                        }
                    }
                });
            }, 3000);
        }
    }
}
</script>
@endpush
@endsection
