@extends('layouts.admin')

@section('breadcrumb', 'Manage Buyers')

@section('content')
<div class="bg-white rounded-3xl shadow-sm border overflow-hidden">
    <div class="p-6 border-b flex justify-between items-center">
        <h3 class="font-bold text-slate-800">Customer List</h3>
        <form action="{{ route('admin.buyers') }}" method="GET" class="relative">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email..." class="w-64 px-4 py-2 bg-slate-50 border-none rounded-xl text-sm focus:ring-2 focus:ring-emerald-500">
        </form>
    </div>

    <table class="w-full text-left">
        <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase">
            <tr>
                <th class="px-6 py-4">ID</th>
                <th class="px-6 py-4">Buyer</th>
                <th class="px-6 py-4">Contact</th>
                <th class="px-6 py-4 text-center">Orders</th>
                <th class="px-6 py-4">Joined</th>
                <th class="px-6 py-4">Status</th>
                <th class="px-6 py-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @foreach($buyers as $buyer)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4 text-sm font-medium text-slate-400">#{{ $buyer->id }}</td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-slate-100 text-slate-600 rounded-full flex items-center justify-center font-bold text-xs uppercase">
                                {{ substr($buyer->name, 0, 1) }}
                            </div>
                            <span class="font-bold text-slate-900">{{ $buyer->name }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-slate-700">{{ $buyer->phone }}</div>
                        <div class="text-[10px] text-slate-400">{{ $buyer->email ?? 'No email' }}</div>
                    </td>
                    <td class="px-6 py-4 text-center text-sm font-bold text-slate-700">{{ $buyer->buyer_orders_count }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $buyer->created_at->format('M d, Y') }}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase {{ $buyer->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            {{ $buyer->is_active ? 'Active' : 'Suspended' }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <form action="{{ route('admin.buyers.suspend', $buyer) }}" method="POST" class="inline">
                            @csrf
                            <button class="text-slate-400 font-bold text-xs hover:text-red-500">
                                {{ $buyer->is_active ? 'Suspend' : 'Unsuspend' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="p-6 bg-slate-50 border-t">
        {{ $buyers->links() }}
    </div>
</div>
@endsection
