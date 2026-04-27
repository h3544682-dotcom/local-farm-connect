@extends('layouts.app')

@section('content')
<div class="min-h-[80vh] flex items-center justify-center px-6">
    <div class="max-w-md w-full bg-white rounded-[40px] shadow-2xl border border-gray-100 p-10">
        <div class="text-center mb-10">
            <div class="w-20 h-20 bg-slate-900 text-white rounded-3xl flex items-center justify-center text-3xl mx-auto mb-6 shadow-xl">🛡️</div>
            <h1 class="text-3xl font-bold text-gray-900">Admin Login</h1>
            <p class="text-gray-500 mt-2">Manage the Local Farm Connect platform</p>
        </div>

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 text-sm">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-6">
            @csrf
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Email Address</label>
                <input type="email" name="email" placeholder="admin@example.com" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all" required>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Password</label>
                <input type="password" name="password" placeholder="••••••••" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all" required>
            </div>

            <button type="submit" class="w-full bg-slate-900 text-white py-5 rounded-[24px] font-bold text-xl shadow-xl hover:bg-black active:scale-95 transition-all">
                Access Admin Panel
            </button>
        </form>
        
        <div class="mt-8 text-center">
            <a href="{{ route('home') }}" class="text-slate-400 text-sm hover:text-slate-600">← Back to Marketplace</a>
        </div>
    </div>
</div>
@endsection
