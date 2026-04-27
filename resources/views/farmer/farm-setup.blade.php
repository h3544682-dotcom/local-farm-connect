@extends('layouts.farmer')

@section('content')
<div class="space-y-8 pb-32">
    <div>
        <h2 class="text-3xl font-bold text-gray-900">Farm Setup</h2>
        <p class="text-gray-500 mt-2">Pin your farm on the map to start selling to nearby buyers.</p>
    </div>

    @if(!$farm)
        <div class="bg-amber-50 border border-amber-200 p-6 rounded-[32px] flex items-start gap-4">
            <span class="text-2xl">🚜</span>
            <div>
                <p class="text-amber-800 font-bold text-sm">Action Required</p>
                <p class="text-amber-700 text-xs mt-1">You must complete your farm profile before you can list products.</p>
            </div>
        </div>
    @endif

    <form action="{{ route('farmer.farm-setup.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        
        <!-- Farm Name -->
        <div class="bg-white p-8 rounded-[40px] shadow-sm border border-gray-100">
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">Farm Name</label>
            <input type="text" name="farm_name" value="{{ old('farm_name', $farm?->farm_name) }}" 
                   placeholder="e.g. Mama Wanjiku's Organic Farm" 
                   class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-none focus:ring-2 focus:ring-emerald-500 font-bold text-lg" required>
            @error('farm_name') <p class="text-red-500 text-xs mt-2">{{ $message }}</p> @enderror
        </div>

        <!-- Location Picker -->
        <div class="bg-white p-8 rounded-[40px] shadow-sm border border-gray-100">
            <div class="flex justify-between items-center mb-6">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest">Farm Location</label>
                <button type="button" id="openMapBtn" class="text-xs font-bold text-emerald-600 bg-emerald-50 px-4 py-2 rounded-full border border-emerald-100 hover:bg-emerald-100 transition-all">
                    📍 Open Map
                </button>
            </div>
            
            <div class="bg-gray-50 p-6 rounded-3xl border border-dashed border-gray-200 text-center">
                <p id="address-display" class="text-sm text-gray-600 font-medium italic">
                    {{ old('address', $farm?->address) ?: 'Tap "Open Map" to pinpoint your farm location...' }}
                </p>
                <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $farm?->latitude) }}">
                <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $farm?->longitude) }}">
                <input type="hidden" name="address" id="address" value="{{ old('address', $farm?->address) }}">
            </div>
            @error('latitude') <p class="text-red-500 text-xs mt-2">Location is required.</p> @enderror
        </div>

        <!-- Delivery Radius -->
        <div class="bg-white p-8 rounded-[40px] shadow-sm border border-gray-100" x-data="{ radius: {{ old('delivery_radius_km', $farm?->delivery_radius_km ?? 15) }} }">
            <div class="flex justify-between items-center mb-6">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest">Delivery Radius</label>
                <span class="text-emerald-600 font-bold" x-text="radius + ' KM'"></span>
            </div>
            <input type="range" name="delivery_radius_km" x-model="radius" min="1" max="50" class="w-full h-2 bg-gray-100 rounded-lg appearance-none cursor-pointer accent-emerald-500">
            <div class="flex justify-between mt-4 text-[10px] text-gray-400 font-bold uppercase">
                <span>1km</span>
                <span>Nearby only</span>
                <span>50km</span>
            </div>
        </div>

        <!-- Farm Description -->
        <div class="bg-white p-8 rounded-[40px] shadow-sm border border-gray-100">
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">About the Farm (Optional)</label>
            <textarea name="farm_description" placeholder="Describe what you grow and how you farm..." 
                      class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-none focus:ring-2 focus:ring-emerald-500 min-h-[120px] font-medium">{{ old('farm_description', $farm?->farm_description) }}</textarea>
        </div>

        <!-- Farm Photo -->
        <div class="bg-white p-8 rounded-[40px] shadow-sm border border-gray-100">
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">Farm Photo</label>
            @if($farm?->farm_photo_path)
                <img src="{{ Storage::url($farm->farm_photo_path) }}" class="w-full h-48 object-cover rounded-2xl mb-4">
            @endif
            <input type="file" name="farm_photo" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
        </div>

        <button type="submit" class="w-full py-6 bg-slate-900 text-white rounded-[28px] font-bold text-xl shadow-2xl hover:bg-black transition-all active:scale-95">
            Save Farm Profile
        </button>
    </form>
</div>

<x-map-picker 
    addressFieldId="address" 
    latFieldId="latitude" 
    lngFieldId="longitude" 
    mapButtonId="openMapBtn" 
/>

<script>
    // Update the visual address display when the hidden field changes
    const addressInput = document.getElementById('address');
    const addressDisplay = document.getElementById('address-display');
    
    if (addressInput && addressDisplay) {
        const observer = new MutationObserver(() => {
            addressDisplay.innerText = addressInput.value || 'Tap "Open Map" to pinpoint your farm location...';
        });
        
        // Unfortunately standard JS doesn't trigger change on programmatic value change
        // We'll use a simple interval or rely on the dispatchEvent in the component
        addressInput.addEventListener('input', () => {
            addressDisplay.innerText = addressInput.value;
        });
    }
</script>
@endsection
