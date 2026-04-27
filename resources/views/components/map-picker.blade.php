@props(['addressFieldId', 'latFieldId', 'lngFieldId', 'mapButtonId' => null])

<div x-data="mapPickerComponent()" @open-map.window="openModal($event.detail)" class="relative">
    <!-- Modal -->
    <div x-show="isOpen" 
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         style="display: none;">
        
        <div class="bg-white rounded-[40px] w-full max-w-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]"
             @click.away="closeModal()">
            
            <div class="p-8 border-b border-gray-100 flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">📍 Select Delivery Location</h3>
                    <p class="text-gray-500 text-sm mt-1">Tap on the map to set your precise location</p>
                </div>
                <button @click="closeModal()" class="text-3xl text-gray-400 hover:text-gray-600 transition-colors">×</button>
            </div>

            <div class="relative flex-1 bg-gray-50 min-h-[300px]">
                <div id="map-picker-container" class="w-full h-[400px] z-10" wire:ignore></div>
                
                <div class="absolute top-4 right-4 z-20">
                    <button type="button" @click="useCurrentLocation()" class="bg-white px-4 py-2 rounded-xl shadow-lg border border-gray-100 text-sm font-bold text-emerald-600 hover:bg-emerald-50 transition-all flex items-center gap-2">
                        <span>🎯</span> Use My Location
                    </button>
                </div>
            </div>

            <div class="p-8 bg-gray-50 border-t border-gray-100">
                <div class="mb-6">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Selected Address</label>
                    <div class="bg-white p-4 rounded-2xl border border-gray-200 text-gray-700 font-medium min-h-[3rem] flex items-center">
                        <span x-text="selectedAddress || 'Click on the map...'" :class="!selectedAddress ? 'text-gray-400 italic' : ''"></span>
                    </div>
                </div>

                <div class="flex gap-4">
                    <button type="button" @click="closeModal()" class="flex-1 px-8 py-4 rounded-2xl font-bold text-gray-500 hover:bg-gray-100 transition-all">Cancel</button>
                    <button type="button" @click="confirmSelection()" 
                            :disabled="!selectedLat"
                            class="flex-1 bg-emerald-600 text-white px-8 py-4 rounded-2xl font-bold shadow-xl hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition-all">
                        Confirm Location
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function mapPickerComponent() {
    return {
        isOpen: false,
        map: null,
        marker: null,
        selectedAddress: '',
        selectedLat: null,
        selectedLng: null,
        targetFields: {
            addressId: '{{ $addressFieldId }}',
            latId: '{{ $latFieldId }}',
            lngId: '{{ $lngFieldId }}'
        },

        init() {
            @if($mapButtonId)
            const btn = document.getElementById('{{ $mapButtonId }}');
            if (btn) {
                btn.addEventListener('click', () => {
                    this.openModal(this.targetFields);
                });
            }
            @endif
        },

        openModal(fields) {
            this.targetFields = fields;
            this.isOpen = true;
            
            setTimeout(() => {
                if (!this.map) {
                    // Initialize map - Center on Kenya
                    this.map = L.map('map-picker-container').setView([0.0236, 37.9062], 6); 
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                    }).addTo(this.map);

                    this.map.on('click', (e) => this.handleMapClick(e.latlng.lat, e.latlng.lng));
                } else {
                    this.map.invalidateSize();
                }
            }, 300);
        },

        closeModal() {
            this.isOpen = false;
        },

        handleMapClick(lat, lng) {
            this.selectedLat = lat;
            this.selectedLng = lng;

            if (this.marker) {
                this.marker.setLatLng([lat, lng]);
            } else {
                this.marker = L.marker([lat, lng]).addTo(this.map);
            }

            this.reverseGeocode(lat, lng);
        },

        async reverseGeocode(lat, lng) {
            this.selectedAddress = 'Fetching address...';
            try {
                // Throttle/Respect OSM policy
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`, {
                    headers: { 'User-Agent': 'LocalFarmConnect/1.0' }
                });
                const data = await response.json();
                this.selectedAddress = data.display_name || `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            } catch (error) {
                console.error('Reverse geocoding failed', error);
                this.selectedAddress = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }
        },

        useCurrentLocation() {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser');
                return;
            }

            navigator.geolocation.getCurrentPosition((position) => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                this.map.setView([lat, lng], 16);
                this.handleMapClick(lat, lng);
            }, () => {
                alert('Unable to retrieve your location. Please check permissions.');
            });
        },

        confirmSelection() {
            if (this.targetFields.addressId) {
                const field = document.getElementById(this.targetFields.addressId);
                if (field) {
                    field.value = this.selectedAddress;
                    // Trigger input event for Alpine.js/Vue/etc
                    field.dispatchEvent(new Event('input'));
                }
            }
            if (this.targetFields.latId) {
                const field = document.getElementById(this.targetFields.latId);
                if (field) field.value = this.selectedLat;
            }
            if (this.targetFields.lngId) {
                const field = document.getElementById(this.targetFields.lngId);
                if (field) field.value = this.selectedLng;
            }
            this.closeModal();
        }
    }
}
</script>
@endpush
