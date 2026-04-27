@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-6 py-12">
    <div class="flex justify-between items-center mb-12">
        <div>
            <h1 class="text-4xl font-bold text-gray-900 tracking-tight">Order History</h1>
            <p class="text-gray-500 mt-2 font-medium">Tracking all your fresh farm purchases</p>
        </div>
        <a href="{{ route('buyer.dashboard') }}" class="bg-gray-100 text-gray-700 px-6 py-3 rounded-2xl font-bold text-sm hover:bg-gray-200 transition-all">← Back to Shop</a>
    </div>

    @forelse($orders as $order)
        <div class="bg-white rounded-[40px] p-8 shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-6 group hover:shadow-xl transition-all">
            <div class="flex items-center gap-6">
                <div class="w-16 h-16 bg-emerald-100 rounded-[20px] flex items-center justify-center text-3xl">📦</div>
                <div>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Order #{{ $order->id }} · {{ $order->created_at->format('d M, Y') }}</p>
                    <h3 class="font-bold text-gray-900 text-xl">{{ $order->farmer->name }}</h3>
                    <p class="text-sm text-emerald-600 font-bold">KES {{ number_format($order->total_amount) }}</p>
                </div>
            </div>

            <div class="flex items-center gap-4 w-full md:w-auto">
                <span class="px-4 py-2 rounded-full font-bold text-[10px] uppercase tracking-widest {{ 
                    $order->status == 'completed' ? 'bg-emerald-100 text-emerald-700' : 
                    ($order->status == 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700')
                }}">
                    {{ str_replace('_', ' ', $order->status) }}
                </span>
                <a href="{{ route('buyer.order.show', $order) }}" class="flex-1 md:flex-none bg-slate-900 text-white px-8 py-4 rounded-2xl font-bold text-sm shadow-lg hover:bg-black active:scale-95 transition-all text-center">
                    View Details
                </a>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-[40px] p-20 text-center shadow-sm border border-gray-100">
            <span class="text-6xl block mb-6">📭</span>
            <h2 class="text-2xl font-bold text-gray-900 mb-4">No orders yet</h2>
            <p class="text-gray-500 mb-10">You haven't made any purchases yet.</p>
            <a href="{{ route('buyer.dashboard') }}" class="inline-block bg-emerald-600 text-white px-10 py-5 rounded-3xl font-bold text-lg shadow-xl hover:bg-emerald-700 active:scale-95 transition-all">Start Shopping</a>
        </div>
    @endforelse

    <div class="mt-8">
        {{ $orders->links() }}
    </div>
</div>
@endsection
