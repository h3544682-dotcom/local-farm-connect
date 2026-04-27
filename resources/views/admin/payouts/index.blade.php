@extends('layouts.admin')

@section('breadcrumb', 'Farmer Payouts')

@section('content')
<div class="bg-white rounded-3xl shadow-sm border overflow-hidden">
    <div class="p-6 border-b flex justify-between items-center bg-slate-50">
        <h3 class="font-bold text-slate-800">B2C Payout Logs</h3>
        <div class="flex gap-4">
            <a href="{{ route('admin.payouts') }}" class="text-xs font-bold {{ !request('filter') ? 'text-slate-900' : 'text-slate-400' }}">All</a>
            <a href="{{ route('admin.payouts', ['filter' => 'failed']) }}" class="text-xs font-bold {{ request('filter') == 'failed' ? 'text-red-600' : 'text-slate-400' }}">Failed Only</a>
        </div>
    </div>

    <table class="w-full text-left">
        <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase">
            <tr>
                <th class="px-6 py-4">ID</th>
                <th class="px-6 py-4">Farmer</th>
                <th class="px-6 py-4 text-center">Order #</th>
                <th class="px-6 py-4">Amount</th>
                <th class="px-6 py-4">Status</th>
                <th class="px-6 py-4">Date</th>
                <th class="px-6 py-4 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @forelse($payouts as $payout)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4 text-sm font-medium text-slate-400">#{{ $payout->id }}</td>
                    <td class="px-6 py-4">
                        <div class="font-bold text-slate-900">{{ $payout->farmer->name }}</div>
                        <div class="text-[10px] text-slate-400">{{ $payout->farmer->phone }}</div>
                    </td>
                    <td class="px-6 py-4 text-center text-sm font-bold text-slate-700">#{{ $payout->order_id }}</td>
                    <td class="px-6 py-4 font-bold text-emerald-600">KES {{ number_format($payout->amount) }}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase 
                            @if($payout->status == 'completed') bg-emerald-100 text-emerald-700
                            @elseif($payout->status == 'failed') bg-red-100 text-red-700
                            @elseif($payout->status == 'processing') bg-amber-100 text-amber-700
                            @else bg-slate-100 text-slate-500 @endif">
                            {{ $payout->status }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-400">{{ $payout->created_at->format('M d, Y') }}</td>
                    <td class="px-6 py-4 text-right">
                        @if($payout->status == 'failed')
                            <form action="{{ route('admin.payouts.retry', $payout) }}" method="POST">
                                @csrf
                                <button class="bg-slate-900 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-black transition-all">Retry Payout</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center py-20 text-slate-400">No payouts found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-6 bg-slate-50 border-t">
        {{ $payouts->links() }}
    </div>
</div>
@endsection
