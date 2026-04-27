@extends('layouts.farmer')

@section('content')
<div x-data="{ tab: 'new' }">
    <!-- Tabs -->
    <div class="flex bg-gray-200 p-1 rounded-2xl mb-8 overflow-x-auto no-scrollbar">
        @foreach(['new', 'accepted', 'delivered', 'completed', 'rejected'] as $t)
            <button @click="tab = '{{ $t }}'" :class="tab === '{{ $t }}' ? 'bg-white shadow-sm text-emerald-700' : 'text-gray-500'" class="flex-1 min-w-[100px] py-3 rounded-xl font-bold transition-all text-xs">
                {{ __('farmer.orders.'.$t) }}
            </button>
        @endforeach
    </div>

    <div class="space-y-6">
        @forelse($orders as $order)
            <div x-show="tab === '{{ in_array($order->status, ['paid', 'accepted', 'delivered', 'completed', 'cancelled']) ? ($order->status == 'paid' ? 'new' : ($order->status == 'cancelled' ? 'rejected' : $order->status)) : 'new' }}'" class="bg-white rounded-[32px] p-6 shadow-lg border border-gray-100 relative overflow-hidden">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <p class="text-[10px] text-gray-400 font-bold uppercase">#{{ $order->id }} · {{ $order->created_at->diffForHumans() }}</p>
                        <h3 class="text-lg font-bold text-gray-900">{{ __('farmer.orders.buyer') }}: {{ $order->buyer->name }}</h3>
                    </div>
                    @if($order->status == 'accepted')
                        <a href="tel:{{ $order->buyer->phone }}" class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center text-xl">📞</a>
                    @endif
                </div>

                <div class="bg-gray-50 rounded-2xl p-4 mb-4">
                    @foreach($order->items as $item)
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-gray-700">{{ $item->quantity }}x {{ $item->product->name }}</span>
                            <span class="font-bold">KES {{ number_format($item->subtotal) }}</span>
                        </div>
                    @endforeach
                    <hr class="my-3 border-gray-200">
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-gray-500">{{ __('farmer.orders.share') }}</span>
                        <span class="text-lg font-bold text-emerald-600">KES {{ number_format($order->total_amount * 0.95) }}</span>
                    </div>
                </div>

                @if($order->status == 'accepted' && $order->delivery_address)
                    <div class="mb-6 p-4 bg-amber-50 rounded-2xl border border-amber-100">
                        <div class="flex justify-between items-start mb-1">
                            <p class="text-[10px] font-bold text-amber-800 uppercase">📍 Delivery Address</p>
                            @if($order->delivery_lat && $order->delivery_lng)
                                <a href="https://www.google.com/maps/search/?api=1&query={{ $order->delivery_lat }},{{ $order->delivery_lng }}" target="_blank" class="text-[10px] font-bold text-blue-600 hover:underline">🧭 Navigate</a>
                            @endif
                        </div>
                        <p class="text-xs text-amber-900">{{ $order->delivery_address }}</p>
                    </div>
                @endif

                <div class="flex gap-3">
                    @if($order->status == 'paid')
                        <form action="{{ route('farmer.orders.accept', $order) }}" method="POST" class="flex-1">
                            @csrf
                            <button class="w-full bg-emerald-600 text-white py-4 rounded-2xl font-bold shadow-lg active:scale-95 transition-all">{{ __('farmer.orders.accept') }}</button>
                        </form>
                        <form action="{{ route('farmer.orders.reject', $order) }}" method="POST" class="flex-1">
                            @csrf
                            <button class="w-full bg-red-50 text-red-600 py-4 rounded-2xl font-bold active:scale-95 transition-all">{{ __('farmer.orders.reject') }}</button>
                        </form>
                    @elseif($order->status == 'pending_payment')
                        <div class="w-full bg-amber-50 p-6 rounded-2xl border border-amber-100">
                            <p class="text-xs font-bold text-amber-800 mb-4 uppercase">Waiting for Payment...</p>
                            <form action="{{ route('farmer.order.confirm_payment', $order) }}" method="POST">
                                @csrf
                                <div class="flex gap-2">
                                    <input type="text" name="mpesa_receipt" placeholder="Enter M-Pesa Receipt (e.g. UDO4O2D8CX)" class="flex-1 px-4 py-3 rounded-xl border-none focus:ring-2 focus:ring-amber-500 text-sm font-bold" required>
                                    <button class="bg-amber-600 text-white px-6 py-3 rounded-xl font-bold text-xs">Confirm</button>
                                </div>
                            </form>
                        </div>
                    @elseif($order->status == 'accepted')
                        <form action="{{ route('farmer.orders.deliver', $order) }}" method="POST" class="w-full">
                            @csrf
                            <button class="w-full bg-blue-600 text-white py-5 rounded-2xl font-bold shadow-lg active:scale-95 transition-all">🚚 {{ __('farmer.orders.mark_delivered') }}</button>
                        </form>
                    @elseif($order->status == 'delivered')
                        <div class="w-full text-center py-4 text-emerald-600 font-bold text-sm">
                            ⏳ {{ __('farmer.orders.payout_processing') }}
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center py-20 bg-white rounded-[40px] shadow-inner text-gray-400">
                <span class="text-4xl block mb-2">📭</span>
                No orders yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
