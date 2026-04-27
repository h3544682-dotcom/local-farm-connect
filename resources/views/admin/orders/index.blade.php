@extends('layouts.admin')

@section('breadcrumb', 'Manage Orders')

@section('content')
<div class="bg-white rounded-3xl shadow-sm border overflow-hidden">
    <div class="p-6 border-b flex justify-between items-center bg-slate-50">
        <div class="flex gap-4">
            <h3 class="font-bold text-slate-800">All Marketplace Orders</h3>
            @if(request('disputed'))
                <span class="bg-rose-100 text-rose-700 px-3 py-1 rounded-full text-[10px] font-bold uppercase">Filtering: Disputed</span>
            @endif
        </div>
        <form action="{{ route('admin.orders') }}" method="GET" class="flex gap-3">
            <select name="status" class="bg-white border-none rounded-xl text-xs font-bold px-4 py-2 focus:ring-emerald-500 shadow-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="pending_payment" {{ request('status') == 'pending_payment' ? 'selected' : '' }}>Pending Payment</option>
                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="accepted" {{ request('status') == 'accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
            <input type="hidden" name="disputed" value="{{ request('disputed') }}">
        </form>
    </div>

    <table class="w-full text-left">
        <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase">
            <tr>
                <th class="px-6 py-4">Order #</th>
                <th class="px-6 py-4">Buyer</th>
                <th class="px-6 py-4">Farmer</th>
                <th class="px-6 py-4">Amount</th>
                <th class="px-6 py-4">Status</th>
                <th class="px-6 py-4">Payment</th>
                <th class="px-6 py-4 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @foreach($orders as $order)
                <tr class="hover:bg-slate-50 transition-colors {{ $order->dispute_flag ? 'bg-rose-50' : '' }}">
                    <td class="px-6 py-4">
                        <div class="font-bold text-slate-900">#{{ $order->id }}</div>
                        <div class="text-[9px] text-slate-400">{{ $order->created_at->format('M d, H:i') }}</div>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $order->buyer->name }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $order->farmer->name }}</td>
                    <td class="px-6 py-4">
                        <div class="font-bold text-slate-900">KES {{ number_format($order->total_amount) }}</div>
                        <div class="text-[9px] text-emerald-600">Fee: KES {{ number_format($order->total_amount * 0.05, 2) }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase 
                            @if($order->status == 'paid') bg-blue-100 text-blue-700
                            @elseif($order->status == 'completed') bg-emerald-600 text-white
                            @elseif($order->status == 'cancelled') bg-red-100 text-red-700
                            @elseif($order->status == 'accepted') bg-amber-100 text-amber-700
                            @else bg-slate-100 text-slate-500 @endif">
                            {{ str_replace('_', ' ', $order->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        @if($order->payment)
                            <span class="text-[10px] font-bold {{ $order->payment->status == 'completed' ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ strtoupper($order->payment->status) }}
                            </span>
                        @else
                            <span class="text-[10px] text-slate-300 font-bold">N/A</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right">
                        <div x-data="{ open: false }">
                            <button @click="open = true" class="text-emerald-600 font-bold text-xs hover:underline">View Details</button>
                            
                            <!-- Simple Modal Implementation -->
                            <div x-show="open" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
                                <div @click.away="open = false" class="bg-white w-full max-w-2xl rounded-3xl p-8 text-left shadow-2xl">
                                    <div class="flex justify-between items-start mb-6">
                                        <h3 class="text-xl font-bold">Order #{{ $order->id }} Details</h3>
                                        <button @click="open = false" class="text-slate-400 text-2xl">×</button>
                                    </div>

                                    @if($order->dispute_flag)
                                        <div class="bg-rose-50 border border-rose-200 p-4 rounded-2xl mb-6">
                                            <p class="text-rose-900 font-bold text-sm">Dispute Reported</p>
                                            <p class="text-rose-700 text-xs mt-1">{{ $order->dispute_reason ?? 'No reason provided' }}</p>
                                            <div class="flex gap-2 mt-4">
                                                <form action="{{ route('admin.orders.resolve', $order) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="action" value="refund">
                                                    <button class="bg-rose-600 text-white px-4 py-2 rounded-xl text-xs font-bold">Refund Buyer</button>
                                                </form>
                                                <form action="{{ route('admin.orders.resolve', $order) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="action" value="release">
                                                    <button class="bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-bold">Release to Farmer</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 gap-8 mb-8">
                                        <div>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase mb-2">Delivery Address</p>
                                            <p class="text-sm text-slate-600 leading-relaxed">{{ $order->delivery_address }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase mb-2">Payment Info</p>
                                            <p class="text-sm text-slate-600">M-Pesa: {{ $order->payment->mpesa_receipt_number ?? 'Pending' }}</p>
                                        </div>
                                    </div>

                                    <button @click="open = false" class="w-full bg-slate-100 py-3 rounded-xl font-bold text-slate-600">Close</button>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="p-6 bg-slate-50 border-t">
        {{ $orders->links() }}
    </div>
</div>
@endsection
