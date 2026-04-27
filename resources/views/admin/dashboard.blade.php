@extends('layouts.admin')

@section('content')
<!-- Pending Alerts -->
@if(collect($alerts)->sum() > 0)
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        @if($alerts['pending_farmers'] > 0)
            <a href="{{ route('admin.farmers', ['filter' => 'pending']) }}" class="bg-amber-50 border border-amber-200 p-4 rounded-2xl flex items-center gap-4">
                <span class="text-2xl">👨‍🌾</span>
                <div>
                    <p class="text-amber-900 font-bold">{{ $alerts['pending_farmers'] }} Farmers awaiting approval</p>
                    <p class="text-amber-700 text-xs">Review registration requests</p>
                </div>
            </a>
        @endif
        @if($alerts['failed_payouts'] > 0)
            <a href="{{ route('admin.payouts', ['filter' => 'failed']) }}" class="bg-red-50 border border-red-200 p-4 rounded-2xl flex items-center gap-4">
                <span class="text-2xl">⚠️</span>
                <div>
                    <p class="text-red-900 font-bold">{{ $alerts['failed_payouts'] }} Failed payouts</p>
                    <p class="text-red-700 text-xs">Action required on B2C requests</p>
                </div>
            </a>
        @endif
        @if($alerts['disputed_orders'] > 0)
            <a href="{{ route('admin.orders', ['disputed' => 1]) }}" class="bg-rose-50 border border-rose-200 p-4 rounded-2xl flex items-center gap-4">
                <span class="text-2xl">⚖️</span>
                <div>
                    <p class="text-rose-900 font-bold">{{ $alerts['disputed_orders'] }} Disputed orders</p>
                    <p class="text-rose-700 text-xs">Resolve customer complaints</p>
                </div>
            </a>
        @endif
    </div>
@endif

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
    <div class="bg-white p-6 rounded-3xl shadow-sm border">
        <p class="text-slate-400 text-xs font-bold uppercase mb-2">Total Farmers</p>
        <h3 class="text-3xl font-bold text-slate-800">{{ $stats['total_farmers'] }}</h3>
        <p class="text-emerald-500 text-xs mt-2">+{{ $stats['new_farmers_month'] }} this month</p>
    </div>
    <div class="bg-white p-6 rounded-3xl shadow-sm border">
        <p class="text-slate-400 text-xs font-bold uppercase mb-2">Total Buyers</p>
        <h3 class="text-3xl font-bold text-slate-800">{{ $stats['total_buyers'] }}</h3>
    </div>
    <div class="bg-white p-6 rounded-3xl shadow-sm border">
        <p class="text-slate-400 text-xs font-bold uppercase mb-2">Total Orders</p>
        <h3 class="text-3xl font-bold text-slate-800">{{ $stats['total_orders'] }}</h3>
    </div>
    <div class="bg-white p-6 rounded-3xl shadow-sm border">
        <p class="text-slate-400 text-xs font-bold uppercase mb-2">Platform Revenue</p>
        <h3 class="text-3xl font-bold text-emerald-600">KES {{ number_format($stats['revenue']) }}</h3>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
    <!-- Recent Orders -->
    <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border overflow-hidden">
        <div class="p-6 border-b flex justify-between items-center">
            <h3 class="font-bold">Recent Orders</h3>
            <a href="{{ route('admin.orders') }}" class="text-emerald-600 text-xs font-bold">View All →</a>
        </div>
        <table class="w-full text-left">
            <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase">
                <tr>
                    <th class="px-6 py-4">Order #</th>
                    <th class="px-6 py-4">Buyer</th>
                    <th class="px-6 py-4">Farmer</th>
                    <th class="px-6 py-4">Amount</th>
                    <th class="px-6 py-4">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($recentOrders as $order)
                    <tr class="hover:bg-slate-50 transition-colors cursor-pointer">
                        <td class="px-6 py-4 font-bold text-slate-900">#{{ $order->id }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $order->buyer->name }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $order->farmer->name }}</td>
                        <td class="px-6 py-4 font-bold">KES {{ number_format($order->total_amount) }}</td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase bg-slate-100 text-slate-600">
                                {{ $order->status }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Sales Chart -->
    <div class="bg-white p-6 rounded-3xl shadow-sm border">
        <h3 class="font-bold mb-6">Sales (Last 7 Days)</h3>
        <canvas id="salesChart" height="300"></canvas>
    </div>
</div>

@push('scripts')
<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($salesData->pluck('date')) !!},
            datasets: [{
                label: 'Sales (KES)',
                data: {!! json_encode($salesData->pluck('total')) !!},
                backgroundColor: '#10b981',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true } }
        }
    });
</script>
@endpush
@endsection
