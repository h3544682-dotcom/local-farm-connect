@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto px-6 py-12" x-data="{ role: 'buyer' }">
    <div class="text-center mb-10">
        <h1 class="text-3xl font-bold text-gray-900">Welcome Back</h1>
        <p class="text-gray-500 mt-2">Login to your Local Farm Connect account</p>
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

    <!-- Role Switcher -->
    <div class="flex bg-gray-100 p-1 rounded-2xl mb-8">
        <button @click="role = 'buyer'" :class="role === 'buyer' ? 'bg-white shadow-sm text-emerald-700' : 'text-gray-500'" class="flex-1 py-3 rounded-xl font-bold transition-all">Buyer</button>
        <button @click="role = 'farmer'" :class="role === 'farmer' ? 'bg-white shadow-sm text-emerald-700' : 'text-gray-500'" class="flex-1 py-3 rounded-xl font-bold transition-all">Farmer</button>
    </div>

    <form action="{{ route('login') }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="role" :value="role">

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-2">Phone Number</label>
            <input type="text" name="phone" placeholder="254712345678" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-emerald-500 transition-all text-lg" required>
        </div>

        <div x-show="role === 'buyer'">
            <label class="block text-sm font-bold text-gray-700 mb-2">Password</label>
            <input type="password" name="password" placeholder="••••••••" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-emerald-500 transition-all text-lg">
        </div>

        <div x-show="role === 'farmer'">
            <label class="block text-sm font-bold text-gray-700 mb-2">4-Digit PIN</label>
            <input type="password" name="pin" maxlength="4" inputmode="numeric" placeholder="••••" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-emerald-500 transition-all text-2xl tracking-[1em] text-center">
        </div>

        <button type="submit" class="w-full bg-emerald-600 text-white py-5 rounded-[24px] font-bold text-xl shadow-xl hover:bg-emerald-700 active:scale-95 transition-all">
            Login
        </button>
    </form>

    <div class="mt-8 text-center space-y-4">
        <p class="text-sm text-gray-500">Don't have an account?</p>
        <div class="flex gap-4 justify-center">
            <a href="{{ route('buyer.register') }}" class="text-emerald-600 font-bold hover:underline">Register as Buyer</a>
            <span class="text-gray-300">|</span>
            <a href="{{ route('farmer.register') }}" class="text-emerald-600 font-bold hover:underline">Register as Farmer</a>
        </div>
    </div>
</div>
@endsection
