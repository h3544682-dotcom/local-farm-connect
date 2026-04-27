@extends('layouts.app')

@section('title', 'SMS Messages')

@section('content')
<div class="max-w-4xl mx-auto py-12 px-6">
    <div class="mb-10">
        <h1 class="text-3xl font-bold text-gray-900">Message History</h1>
        <p class="text-gray-500 mt-2 font-medium">View all SMS notifications sent to your phone.</p>
    </div>

    <div class="bg-white rounded-[40px] shadow-sm border border-gray-100 overflow-hidden">
        @forelse($messages as $message)
            <a href="{{ route('inbox.show', $message->id) }}" class="flex items-center gap-6 px-8 py-6 hover:bg-gray-50 transition-all border-b border-gray-50 last:border-0 group">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl flex-shrink-0 transition-transform group-hover:scale-110 {{ 
                    $message->type == 'order_paid' ? 'bg-green-100 text-green-600' : (
                    $message->type == 'new_order' ? 'bg-blue-100 text-blue-600' : (
                    $message->type == 'payout_completed' ? 'bg-amber-100 text-amber-600' : 'bg-gray-100 text-gray-600'))
                }}">
                    {{ 
                        $message->type == 'order_paid' ? '💰' : (
                        $message->type == 'new_order' ? '🔔' : (
                        $message->type == 'payout_completed' ? '🏦' : '💬'))
                    }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between items-center mb-1">
                        <h3 class="font-bold text-gray-900 truncate">
                            {{ ucfirst(str_replace('_', ' ', $message->type)) }}
                        </h3>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">{{ $message->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-gray-500 text-sm font-medium line-clamp-1">{{ $message->message }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @if($message->status == 'sent')
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></span>
                    @elseif($message->status == 'failed')
                        <span class="w-2 h-2 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.5)]"></span>
                    @else
                        <span class="w-2 h-2 rounded-full bg-amber-400 shadow-[0_0_8px_rgba(251,191,36,0.5)]"></span>
                    @endif
                    <span class="text-2xl text-gray-200 group-hover:translate-x-2 transition-transform">→</span>
                </div>
            </a>
        @empty
            <div class="py-20 text-center">
                <div class="text-64 mb-6">📭</div>
                <h3 class="text-xl font-bold text-gray-900">Your inbox is empty</h3>
                <p class="text-gray-500 mt-2">Notifications will appear here when you place orders or receive payments.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $messages->links() }}
    </div>
</div>
@endsection
