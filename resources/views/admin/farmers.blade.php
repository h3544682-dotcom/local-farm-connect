@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-10">
    <div class="flex justify-between items-center mb-10">
        <h1 class="text-3xl font-bold">Manage Farmers</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.farmers') }}" class="text-sm font-bold text-gray-500 hover:text-emerald-600">All</a>
            <a href="{{ route('admin.farmers', ['pending' => 1]) }}" class="text-sm font-bold text-red-500 hover:underline">Pending Only</a>
        </div>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50 text-xs font-bold text-gray-400 uppercase">
                    <th class="px-6 py-4">Farmer</th>
                    <th class="px-6 py-4">Phone</th>
                    <th class="px-6 py-4">Location</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($farmers as $farmer)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-bold text-gray-900">{{ $farmer->name }}</td>
                        <td class="px-6 py-4">{{ $farmer->phone }}</td>
                        <td class="px-6 py-4 text-gray-500">{{ $farmer->location }}</td>
                        <td class="px-6 py-4">
                            @if($farmer->is_approved)
                                <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-[10px] font-bold uppercase">APPROVED</span>
                            @else
                                <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-[10px] font-bold uppercase">PENDING</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if(!$farmer->is_approved)
                                <form action="{{ route('admin.farmers.approve', $farmer) }}" method="POST">
                                    @csrf
                                    <button class="bg-emerald-600 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-emerald-700">Approve</button>
                                </form>
                            @else
                                <button class="text-gray-400 text-sm font-bold">Manage</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $farmers->links() }}
    </div>
</div>
@endsection
