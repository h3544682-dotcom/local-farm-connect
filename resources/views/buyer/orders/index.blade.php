@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-12">
    <div class="flex justify-between items-center mb-10">
        <h1 class="text-3xl font-bold">My Orders</h1>
        <a href="{{ route('buyer.dashboard') }}" class="text-emerald-600 font-bold hover:underline">← Continue Shopping</a>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        @if($orders->isEmpty())
            <div class="text-center py-20">
                <span class="text-5xl block mb-4">📦</span>
                <p class="text-gray-400">You haven't placed any orders yet.</p>
            </div>
        @else
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50 text-xs font-bold text-gray-400 uppercase">
                        <th class="px-6 py-4">Order #</th>
                        <th class="px-6 py-4">Farmer</th>
                        <th class="px-6 py-4">Total</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($orders as $order)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 font-bold text-gray-900">#{{ $order->id }}</td>
                            <td class="px-6 py-4 text-gray-700">{{ $order->farmer->name }}</td>
                            <td class="px-6 py-4 font-bold">KES {{ number_format($order->total_amount) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'pending_payment' => 'bg-amber-100 text-amber-700',
                                        'paid' => 'bg-blue-100 text-blue-700',
                                        'accepted' => 'bg-emerald-100 text-emerald-700',
                                        'delivered' => 'bg-purple-100 text-purple-700',
                                        'completed' => 'bg-emerald-600 text-white',
                                        'cancelled' => 'bg-red-100 text-red-700',
                                    ];
                                @endphp
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase {{ $statusColors[$order->status] ?? 'bg-gray-100' }}">
                                    {{ str_replace('_', ' ', $order->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-400 text-sm">{{ $order->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                <a href="{{ route('buyer.orders.show', $order) }}" class="text-emerald-600 font-bold hover:underline">View Details</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="mt-8">
        {{ $orders->links() }}
    </div>
</div>
@endsection
