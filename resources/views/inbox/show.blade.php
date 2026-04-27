@extends('layouts.app')

@section('title', 'Message Details')

@section('content')
<div class="max-w-3xl mx-auto py-12 px-6">
    <a href="{{ route('inbox') }}" class="inline-flex items-center gap-2 text-gray-400 hover:text-emerald-600 font-bold text-sm mb-10 transition-colors group">
        <span class="group-hover:-translate-x-1 transition-transform">←</span> Back to Inbox
    </a>

    <div class="bg-white rounded-[40px] shadow-sm border border-gray-100 p-10">
        <div class="flex items-center gap-8 mb-10 pb-10 border-b border-gray-50">
            <div class="w-20 h-20 rounded-[32px] flex items-center justify-center text-4xl {{ 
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
            <div>
                <div class="flex items-center gap-3 mb-1">
                    <h1 class="text-2xl font-bold text-gray-900">{{ ucfirst(str_replace('_', ' ', $message->type)) }}</h1>
                    <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest {{ 
                        $message->status == 'sent' ? 'bg-emerald-100 text-emerald-600' : (
                        $message->status == 'failed' ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-600')
                    }}">
                        {{ $message->status }}
                    </span>
                </div>
                <p class="text-gray-400 font-medium">{{ $message->created_at->format('M d, Y \a\t h:i A') }}</p>
            </div>
        </div>

        <div class="space-y-10">
            <div>
                <h4 class="text-xs font-bold text-gray-300 uppercase tracking-[0.2em] mb-4">Message Content</h4>
                <div class="bg-gray-50 p-8 rounded-[32px] text-gray-700 leading-relaxed font-medium">
                    {{ $message->message }}
                </div>
            </div>

            <div class="grid grid-cols-2 gap-8">
                <div>
                    <h4 class="text-xs font-bold text-gray-300 uppercase tracking-[0.2em] mb-2">Recipient</h4>
                    <p class="font-bold text-gray-900">{{ $message->recipient_phone }}</p>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-gray-300 uppercase tracking-[0.2em] mb-2">Tracking ID</h4>
                    <p class="font-mono text-xs text-gray-400">{{ $message->africastalking_message_id ?? 'N/A' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
