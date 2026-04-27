@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-12">
    <div class="mb-10 flex items-center gap-4">
        <a href="{{ route('buyer.orders') }}" class="w-10 h-10 bg-white shadow-sm border border-gray-100 rounded-full flex items-center justify-center hover:bg-gray-50 transition-all">←</a>
        <h1 class="text-3xl font-bold">Order #{{ $order->id }}</h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Main Details -->
        <div class="md:col-span-2 space-y-6">
            <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-lg mb-6">Items Ordered</h3>
                <div class="space-y-4">
                    @foreach($order->items as $item)
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="text-gray-400 text-sm">{{ $item->quantity }}x</span>
                                <span class="font-medium">{{ $item->product->name }}</span>
                            </div>
                            <span class="font-bold">KES {{ number_format($item->subtotal) }}</span>
                        </div>
                    @endforeach
                    <hr class="border-gray-50 my-4">
                    <div class="flex justify-between text-gray-500 text-sm">
                        <span>Delivery Fee</span>
                        <span>KES {{ number_format($order->delivery_fee) }}</span>
                    </div>
                    <div class="flex justify-between text-xl font-bold pt-2">
                        <span>Total</span>
                        <span class="text-emerald-600">KES {{ number_format($order->total_amount) }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-lg mb-4">Delivery Information</h3>
                <p class="text-gray-600 text-sm leading-relaxed">
                    {{ $order->delivery_address ?? 'No address provided' }}
                </p>
                <div class="mt-4 p-4 bg-emerald-50 rounded-2xl border border-emerald-100 flex items-center gap-3 text-emerald-800 text-sm">
                    <span>🚛</span>
                    <span>Method: {{ $order->delivery_method == 'farmer_delivery' ? 'Farmer Delivery' : 'Pickup' }}</span>
                </div>
            </div>
        </div>

        <!-- Sidebar Status -->
        <div class="space-y-6">
            <div class="bg-white p-8 rounded-3xl shadow-xl border border-gray-100">
                <h3 class="font-bold text-lg mb-6">Order Status</h3>
                
                <div class="space-y-8 relative">
                    <!-- Timeline vertical line -->
                    <div class="absolute left-3 top-2 bottom-2 w-0.5 bg-gray-100"></div>

                    @php
                        $statuses = [
                            'pending_payment' => ['label' => 'Pending Payment', 'icon' => '💳'],
                            'paid' => ['label' => 'Paid', 'icon' => '✅'],
                            'accepted' => ['label' => 'Farmer Accepted', 'icon' => '👨‍🌾'],
                            'delivered' => ['label' => 'Delivered', 'icon' => '📦'],
                            'completed' => ['label' => 'Completed', 'icon' => '⭐'],
                        ];
                        $currentStatusIndex = array_search($order->status, array_keys($statuses));
                        if ($currentStatusIndex === false) $currentStatusIndex = -1;
                    @endphp

                    @foreach($statuses as $key => $data)
                        @php
                            $isPast = array_search($key, array_keys($statuses)) <= $currentStatusIndex;
                            $isCurrent = $key == $order->status;
                        @endphp
                        <div class="flex items-start gap-4 relative z-10">
                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] {{ $isPast ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-400' }}">
                                {{ $isPast ? '✓' : '' }}
                            </div>
                            <div>
                                <p class="text-sm font-bold {{ $isPast ? 'text-gray-900' : 'text-gray-400' }}">{{ $data['label'] }}</p>
                                @if($isCurrent)
                                    <p class="text-[10px] text-emerald-600 font-bold uppercase tracking-wider">Current Status</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($order->status == 'pending_payment')
                    <form action="{{ route('order.pay', $order) }}" method="POST" class="mt-10">
                        @csrf
                        <button class="w-full bg-emerald-600 text-white py-4 rounded-2xl font-bold shadow-lg hover:bg-emerald-700 transition-all">
                            Retry Payment
                        </button>
                    </form>
                @endif
            </div>

            <div class="bg-gray-900 text-white p-6 rounded-3xl shadow-xl">
                <h4 class="font-bold mb-4">Contact Farmer</h4>
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 bg-white/10 rounded-full flex items-center justify-center text-xl">👨‍🌾</div>
                    <div>
                        <p class="font-bold">{{ $order->farmer->name }}</p>
                        <p class="text-xs text-gray-400">{{ $order->farmer->location }}</p>
                    </div>
                </div>
                <a href="tel:{{ $order->farmer->phone }}" class="block w-full bg-emerald-500 text-white text-center py-3 rounded-xl font-bold hover:bg-emerald-600 transition-all">
                    Call Farmer
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
