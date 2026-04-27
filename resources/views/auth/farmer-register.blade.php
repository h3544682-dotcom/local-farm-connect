@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto px-6 py-12">
    <div class="text-center mb-10">
        <h1 class="text-3xl font-bold text-gray-900">Farmer Registration</h1>
        <p class="text-gray-500 mt-2">Start selling your products directly to buyers</p>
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

    <form action="{{ route('farmer.register') }}" method="POST" class="space-y-6">
        @csrf
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-2">Full Name</label>
            <input type="text" name="name" placeholder="Joseph Kariuki" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white transition-all text-lg" required>
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-2">Phone Number</label>
            <input type="text" name="phone" placeholder="254712345678" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white transition-all text-lg" required>
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-2">Location (e.g. Nakuru Town)</label>
            <input type="text" name="location" placeholder="Nakuru, Green Estate" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white transition-all text-lg">
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Create 4-Digit PIN</label>
                <input type="password" name="pin" maxlength="4" inputmode="numeric" placeholder="••••" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white transition-all text-xl text-center font-bold tracking-widest" required>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Confirm PIN</label>
                <input type="password" name="pin_confirmation" maxlength="4" inputmode="numeric" placeholder="••••" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white transition-all text-xl text-center font-bold tracking-widest" required>
            </div>
        </div>

        <button type="submit" class="w-full bg-emerald-600 text-white py-5 rounded-[24px] font-bold text-xl shadow-xl hover:bg-emerald-700 active:scale-95 transition-all">
            Register Now
        </button>
    </form>

    <p class="mt-8 text-center text-sm text-gray-500">
        Already have an account? <a href="{{ route('login') }}" class="text-emerald-600 font-bold hover:underline">Login here</a>
    </p>
</div>
@endsection
