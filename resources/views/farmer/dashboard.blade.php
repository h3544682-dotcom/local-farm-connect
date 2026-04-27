@extends('layouts.farmer')

@section('content')
<div class="space-y-6">
    <!-- Orders Card -->
    <a href="{{ route('farmer.orders') }}" class="farmer-card flex items-center justify-between group">
        <div class="flex items-center gap-6">
            <div class="w-16 h-16 bg-blue-100 rounded-[20px] flex items-center justify-center text-3xl group-hover:rotate-12 transition-all">📦</div>
            <div>
                <h2 class="font-bold text-xl text-gray-900">{{ __('farmer.dashboard.orders') }}</h2>
                @if($stats['new_orders'] > 0)
                    <p class="text-blue-600 font-bold text-sm">{{ __('farmer.dashboard.new_orders', ['count' => $stats['new_orders']]) }}</p>
                @endif
            </div>
        </div>
        <span class="text-gray-300 text-2xl">→</span>
    </a>

    <!-- Products Card -->
    <a href="{{ route('farmer.products') }}" class="farmer-card flex items-center justify-between group">
        <div class="flex items-center gap-6">
            <div class="w-16 h-16 bg-amber-100 rounded-[20px] flex items-center justify-center text-3xl group-hover:rotate-12 transition-all">🌽</div>
            <div>
                <h2 class="font-bold text-xl text-gray-900">{{ __('farmer.dashboard.products') }}</h2>
                <p class="text-amber-600 font-bold text-sm">{{ __('farmer.dashboard.product_count', ['count' => $stats['active_products']]) }}</p>
            </div>
        </div>
        <span class="text-gray-300 text-2xl">→</span>
    </a>

    <!-- Money Card -->
    <a href="{{ route('farmer.money') }}" class="farmer-card flex items-center justify-between group">
        <div class="flex items-center gap-6">
            <div class="w-16 h-16 bg-emerald-100 rounded-[20px] flex items-center justify-center text-3xl group-hover:rotate-12 transition-all">💰</div>
            <div>
                <h2 class="font-bold text-xl text-gray-900">{{ __('farmer.dashboard.money') }}</h2>
                <p class="text-emerald-600 font-bold text-sm">{{ __('farmer.dashboard.earnings_month', ['amount' => number_format($stats['monthly_earnings'])]) }}</p>
            </div>
        </div>
        <span class="text-gray-300 text-2xl">→</span>
    </a>

    <!-- Farm Profile Card -->
    <a href="{{ route('farmer.farm-setup') }}" class="farmer-card flex items-center justify-between group">
        <div class="flex items-center gap-6">
            <div class="w-16 h-16 bg-purple-100 rounded-[20px] flex items-center justify-center text-3xl group-hover:rotate-12 transition-all">🚜</div>
            <div>
                <h2 class="font-bold text-xl text-gray-900">Farm Profile</h2>
                <p class="text-purple-600 font-bold text-sm">Update location & radius</p>
            </div>
        </div>
        <span class="text-gray-300 text-2xl">→</span>
    </a>
</div>
@endsection
