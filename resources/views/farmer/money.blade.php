@extends('layouts.farmer')

@section('content')
<div class="space-y-6">
    <!-- Earnings Summary -->
    <div class="bg-gradient-to-br from-gray-900 to-slate-800 p-8 rounded-[40px] shadow-2xl text-white relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-40 h-40 bg-emerald-500/20 rounded-full blur-3xl"></div>
        <p class="text-gray-400 font-bold uppercase tracking-widest text-[10px] mb-2">{{ __('farmer.money.total_earnings') }}</p>
        <h2 class="text-4xl font-bold mb-4">KES {{ number_format($monthlyEarnings) }}</h2>
        <p class="text-[10px] text-emerald-400 font-medium">{{ __('farmer.money.fee_note') }}</p>
    </div>

    <!-- Info Box -->
    <div class="bg-blue-50 border border-blue-100 p-6 rounded-[32px] flex items-start gap-4">
        <span class="text-2xl">📱</span>
        <p class="text-xs text-blue-900 leading-relaxed font-medium">
            {{ __('farmer.money.mpesa_note') }}
        </p>
    </div>

    <!-- Payout History -->
    <div class="mt-10">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold text-gray-900">{{ __('farmer.money.history') }}</h3>
            <button class="text-emerald-600 font-bold text-xs uppercase tracking-wider">Export CSV</button>
        </div>

        <div class="space-y-3">
            @forelse($payouts as $payout)
                <div class="bg-white p-5 rounded-[24px] shadow-sm border border-gray-100 flex justify-between items-center">
                    <div>
                        <p class="text-[9px] text-gray-400 font-bold uppercase mb-1">{{ $payout->created_at->format('d M, Y') }}</p>
                        <p class="font-bold text-gray-900 text-sm">{{ __('farmer.money.order_no') }} {{ $payout->order_id }}</p>
                        <span class="text-[9px] px-2 py-0.5 rounded-full font-bold uppercase {{ $payout->status == 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $payout->status }}
                        </span>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold text-emerald-600">+KES {{ number_format($payout->amount) }}</p>
                    </div>
                </div>
            @empty
                <div class="text-center py-20 text-gray-400">
                    No payments yet.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $payouts->links() }}
        </div>
    </div>
</div>
@endsection
