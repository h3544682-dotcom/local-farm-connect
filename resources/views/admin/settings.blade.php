@extends('layouts.admin')

@section('breadcrumb', 'Platform Settings')

@section('content')
<div class="max-w-4xl">
    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-8">
        @csrf
        
        <!-- General Settings -->
        <div class="bg-white rounded-3xl shadow-sm border p-8">
            <h3 class="text-xl font-bold mb-6 flex items-center gap-2">
                <span>🌍</span> General Settings
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Platform Name</label>
                    <input type="text" name="platform_name" value="{{ \App\Models\Setting::get('platform_name', 'Local Farm Connect') }}" class="w-full px-4 py-3 rounded-xl bg-slate-50 border-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Support Phone</label>
                    <input type="text" name="support_phone" value="{{ \App\Models\Setting::get('support_phone', '254700000000') }}" class="w-full px-4 py-3 rounded-xl bg-slate-50 border-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>
        </div>

        <!-- Pricing & Fees -->
        <div class="bg-white rounded-3xl shadow-sm border p-8">
            <h3 class="text-xl font-bold mb-6 flex items-center gap-2">
                <span>💰</span> Pricing & Fees
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Commission Rate (%)</label>
                    <input type="number" step="0.1" name="commission_rate" value="{{ \App\Models\Setting::get('commission_rate', 5) }}" class="w-full px-4 py-3 rounded-xl bg-slate-50 border-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-[10px] text-slate-400 mt-2">Deducted from farmer's share per order</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Delivery Fee (KES)</label>
                    <input type="number" name="delivery_fee" value="{{ \App\Models\Setting::get('delivery_fee', 50) }}" class="w-full px-4 py-3 rounded-xl bg-slate-50 border-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-[10px] text-slate-400 mt-2">Flat fee for farmer delivery</p>
                </div>
            </div>
        </div>

        <!-- M-Pesa Settings -->
        <div class="bg-white rounded-3xl shadow-sm border p-8">
            <h3 class="text-xl font-bold mb-6 flex items-center gap-2">
                <span>📱</span> M-Pesa Integration
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Environment</label>
                    <select name="mpesa_env" class="w-full px-4 py-3 rounded-xl bg-slate-50 border-none focus:ring-2 focus:ring-emerald-500">
                        <option value="sandbox" {{ \App\Models\Setting::get('mpesa_env') == 'sandbox' ? 'selected' : '' }}>Sandbox (Test)</option>
                        <option value="production" {{ \App\Models\Setting::get('mpesa_env') == 'production' ? 'selected' : '' }}>Production (Live)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Default Till/Shortcode</label>
                    <input type="text" name="mpesa_shortcode" value="{{ \App\Models\Setting::get('mpesa_shortcode', '174379') }}" class="w-full px-4 py-3 rounded-xl bg-slate-50 border-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="bg-emerald-600 text-white px-10 py-4 rounded-2xl font-bold shadow-xl shadow-emerald-100 hover:bg-emerald-700 transition-all active:scale-95">
                Save All Settings
            </button>
        </div>
    </form>
</div>
@endsection
