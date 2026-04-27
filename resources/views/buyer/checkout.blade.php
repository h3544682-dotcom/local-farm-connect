@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-6 py-12" x-data="checkoutData()">
    <h1 class="text-4xl font-bold mb-10 text-center">Checkout</h1>

    <form id="checkoutForm" action="{{ route('buyer.order.place') }}" method="POST" @submit.prevent="submitForm">
        @csrf
        <div class="space-y-8">
            <!-- Delivery Method -->
            <div class="bg-white rounded-[40px] p-10 shadow-sm border border-gray-100">
                <h3 class="text-xl font-bold mb-6 flex items-center gap-3">🚚 Delivery Method</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="relative flex flex-col p-6 rounded-3xl border-2 cursor-pointer transition-all" :class="deliveryMethod === 'delivery' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-100 hover:border-gray-200'">
                        <input type="radio" name="delivery_method" value="delivery" x-model="deliveryMethod" class="sr-only">
                        <span class="text-lg font-bold mb-1">Deliver to Me</span>
                        <span class="text-xs text-gray-500">Farmer brings it to your door</span>
                        <span class="mt-4 text-emerald-600 font-bold">KES {{ number_format($deliveryFee) }}</span>
                    </label>
                    <label class="relative flex flex-col p-6 rounded-3xl border-2 cursor-pointer transition-all" :class="deliveryMethod === 'pickup' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-100 hover:border-gray-200'">
                        <input type="radio" name="delivery_method" value="pickup" x-model="deliveryMethod" class="sr-only">
                        <span class="text-lg font-bold mb-1">Self-Pickup</span>
                        <span class="text-xs text-gray-500">Pick it up from the farm</span>
                        <span class="mt-4 text-emerald-600 font-bold">Free</span>
                    </label>
                </div>

                <div x-show="deliveryMethod === 'delivery'" class="mt-8 space-y-4" x-transition>
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-sm font-bold text-gray-700">Delivery Address & Directions</label>
                        <button type="button" id="openMapBtn" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 flex items-center gap-1 bg-emerald-50 px-3 py-1.5 rounded-full border border-emerald-100 transition-all">
                            📍 Pick on Map
                        </button>
                    </div>
                    <textarea name="delivery_address" id="delivery_address" placeholder="e.g. Blue Gate, near St. Mary's School, Nakuru" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-none focus:ring-2 focus:ring-emerald-500 min-h-[120px] font-medium" :required="deliveryMethod === 'delivery'"></textarea>
                    <input type="hidden" name="delivery_lat" id="delivery_lat">
                    <input type="hidden" name="delivery_lng" id="delivery_lng">
                </div>
            </div>

            <x-map-picker 
                addressFieldId="delivery_address" 
                latFieldId="delivery_lat" 
                lngFieldId="delivery_lng" 
                mapButtonId="openMapBtn" 
            />

            <!-- Payment Method -->
            <div class="bg-white rounded-[40px] p-10 shadow-sm border border-gray-100">
                <h3 class="text-xl font-bold mb-6 flex items-center gap-3">💳 Payment Method</h3>
                <div class="flex items-center gap-6 p-6 rounded-3xl border-2 border-emerald-500 bg-emerald-50">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/15/M-PESA_LOGO-01.svg/512px-M-PESA_LOGO-01.svg.png" class="h-8">
                    <div>
                        <p class="font-bold text-gray-900">M-Pesa STK Push</p>
                        <p class="text-xs text-gray-500">You will receive a prompt on your phone</p>
                    </div>
                </div>
                
                <div class="mt-8">
                    <label class="block text-sm font-bold text-gray-700 mb-2">M-Pesa Phone Number</label>
                    <input type="text" name="phone" value="{{ auth()->user()->phone }}" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-none focus:ring-2 focus:ring-emerald-500 text-lg font-bold" required>
                    <p class="mt-3 text-[10px] text-amber-600 font-bold uppercase tracking-widest bg-amber-50 p-3 rounded-xl border border-amber-100">
                        🧪 Sandbox Test: Use 254708374149, PIN 123456
                    </p>
                </div>
            </div>

            <!-- Summary & Pay -->
            <div class="bg-slate-900 text-white rounded-[40px] p-10 shadow-2xl">
                <div class="flex justify-between items-center mb-10">
                    <div>
                        <p class="text-slate-400 font-bold uppercase tracking-widest text-[10px] mb-1">Total to Pay</p>
                        <h2 class="text-4xl font-bold">KES <span x-text="deliveryMethod === 'delivery' ? '{{ number_format($subtotal + $deliveryFee) }}' : '{{ number_format($subtotal) }}'"></span></h2>
                    </div>
                    <div class="text-right">
                        <p class="text-slate-400 text-xs font-medium">{{ count($cart) }} Items from {{ collect($cart)->pluck('farmer_id')->unique()->count() }} Farmers</p>
                    </div>
                </div>

                <button type="submit" :disabled="loading" class="w-full bg-emerald-500 hover:bg-emerald-400 text-white py-6 rounded-[28px] font-bold text-xl shadow-xl active:scale-95 transition-all disabled:opacity-50">
                    <span x-show="!loading">Pay with M-Pesa</span>
                    <span x-show="loading" class="flex items-center justify-center gap-3">
                        <svg class="animate-spin h-6 w-6 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Sending Request...
                    </span>
                </button>
                <p class="text-center text-[10px] text-slate-500 mt-6 uppercase tracking-widest font-bold">Encrypted & Secure Payment</p>
            </div>
        </div>
    </form>

    <!-- Payment Simulation Modal -->
    <template x-if="showSimulation">
        <div class="fixed inset-0 bg-slate-900/90 backdrop-blur-sm z-50 flex items-center justify-center p-6">
            <div class="bg-white rounded-[40px] p-10 max-w-md w-full text-center shadow-2xl">
                <div class="mb-8">
                    <div class="relative h-24 w-24 mx-auto">
                        <svg class="h-full w-full -rotate-90 text-emerald-500" viewBox="0 0 100 100">
                            <circle class="opacity-20" cx="50" cy="50" r="45" stroke="currentColor" stroke-width="10" fill="none"/>
                            <circle cx="50" cy="50" r="45" stroke="currentColor" stroke-width="10" fill="none" stroke-dasharray="283" :stroke-dashoffset="283 - (283 * (30 - timeLeft) / 30)" class="transition-all duration-1000 ease-linear"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-2xl font-black text-slate-900" x-text="timeLeft">30</span>
                        </div>
                    </div>
                </div>
                
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Simulating Payment...</h3>
                <p class="text-slate-500 font-medium mb-8 text-sm">Please check your phone for the M-Pesa prompt. Completing payment automatically in <span x-text="timeLeft">30</span> seconds for demo purposes.</p>
                
                <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden mb-2">
                    <div class="h-full bg-emerald-500 transition-all duration-1000 ease-linear" :style="`width: ${((30 - timeLeft) / 30) * 100}%`"></div>
                </div>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Safaricom Sandbox Mode</p>
            </div>
        </div>
    </template>
</div>

<script>
function checkoutData() {
    return {
        deliveryMethod: 'delivery',
        loading: false,
        showSimulation: false,
        timeLeft: 30,
        orderId: null,

        async submitForm() {
            this.loading = true;
            const formData = new FormData(document.getElementById('checkoutForm'));

            try {
                const response = await fetch('{{ route('buyer.order.place') }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    const error = await response.json();
                    throw new Error(error.message || 'Server error');
                }

                const result = await response.json();

                if (result.success) {
                    this.orderId = result.order_id;
                    this.startSimulation();
                } else {
                    alert(result.message || 'Something went wrong.');
                    this.loading = false;
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred: ' + error.message);
                this.loading = false;
            }
        },

        startSimulation() {
            this.showSimulation = true;
            this.timeLeft = 30;

            const timer = setInterval(() => {
                if (this.timeLeft > 0) {
                    this.timeLeft--;
                } else {
                    clearInterval(timer);
                    this.completePayment();
                }
            }, 1000);
        },

        async completePayment() {
            try {
                const response = await fetch('{{ route('api.simulate-payment-success') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ order_id: this.orderId })
                });

                const result = await response.json();

                if (result.success) {
                    window.location.href = result.redirect_url;
                } else {
                    alert('Simulation failed: ' + result.message);
                    this.loading = false;
                    this.showSimulation = false;
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred during simulation.');
                this.loading = false;
                this.showSimulation = false;
            }
        }
    }
}
</script>
@endsection
