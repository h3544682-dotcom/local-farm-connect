@extends('layouts.admin')

@section('breadcrumb', 'Manage Farmers')

@section('content')
<div class="bg-white rounded-3xl shadow-sm border overflow-hidden">
    <div class="p-6 border-b flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex bg-slate-100 p-1 rounded-xl">
            <a href="{{ route('admin.farmers') }}" class="px-4 py-2 rounded-lg text-xs font-bold {{ !request('filter') ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500' }}">All</a>
            <a href="{{ route('admin.farmers', ['filter' => 'pending']) }}" class="px-4 py-2 rounded-lg text-xs font-bold {{ request('filter') == 'pending' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500' }}">Pending</a>
            <a href="{{ route('admin.farmers', ['filter' => 'approved']) }}" class="px-4 py-2 rounded-lg text-xs font-bold {{ request('filter') == 'approved' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500' }}">Approved</a>
            <a href="{{ route('admin.farmers', ['filter' => 'suspended']) }}" class="px-4 py-2 rounded-lg text-xs font-bold {{ request('filter') == 'suspended' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500' }}">Suspended</a>
        </div>
        
        <form action="{{ route('admin.farmers') }}" method="GET" class="relative w-full md:w-64">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or phone..." class="w-full px-4 py-2 bg-slate-50 border-none rounded-xl text-sm focus:ring-2 focus:ring-emerald-500">
            <span class="absolute right-4 top-2.5 text-slate-400">🔍</span>
        </form>
    </div>

    <table class="w-full text-left">
        <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase">
            <tr>
                <th class="px-6 py-4">ID</th>
                <th class="px-6 py-4">Farmer</th>
                <th class="px-6 py-4">Contact</th>
                <th class="px-6 py-4">Location</th>
                <th class="px-6 py-4 text-center">Products</th>
                <th class="px-6 py-4">Status</th>
                <th class="px-6 py-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @foreach($farmers as $farmer)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4 text-sm font-medium text-slate-400">#{{ $farmer->id }}</td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center font-bold text-xs">
                                {{ substr($farmer->name, 0, 1) }}
                            </div>
                            <span class="font-bold text-slate-900">{{ $farmer->name }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $farmer->phone }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $farmer->location ?? 'N/A' }}</td>
                    <td class="px-6 py-4 text-center text-sm font-bold text-slate-700">{{ $farmer->products_count }}</td>
                    <td class="px-6 py-4">
                        @if($farmer->is_active && $farmer->is_approved)
                            <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase bg-emerald-100 text-emerald-700">Approved</span>
                        @elseif(!$farmer->is_approved)
                            <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase bg-amber-100 text-amber-700">Pending</span>
                        @else
                            <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase bg-red-100 text-red-700">Suspended</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right space-x-2">
                        @if(!$farmer->is_approved)
                            <form action="{{ route('admin.farmers.approve', $farmer) }}" method="POST" class="inline">
                                @csrf
                                <button class="text-emerald-600 font-bold text-xs hover:underline">Approve</button>
                            </form>
                        @endif
                        <form action="{{ route('admin.farmers.suspend', $farmer) }}" method="POST" class="inline">
                            @csrf
                            <button class="text-slate-400 font-bold text-xs hover:text-red-500">{{ $farmer->is_active ? 'Suspend' : 'Unsuspend' }}</button>
                        </form>
                        <form action="{{ route('admin.farmers.reset-pin', $farmer) }}" method="POST" class="inline" onsubmit="return confirm('Reset PIN for {{ $farmer->name }}?')">
                            @csrf
                            <button class="text-slate-400 font-bold text-xs hover:text-amber-600">Reset PIN</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="p-6 bg-slate-50 border-t">
        {{ $farmers->links() }}
    </div>
</div>
@endsection
