@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-6 py-8" x-data="buyerDashboard()">
    
    <!-- Proximity Banner -->
    @if(auth()->check() && !auth()->user()->default_latitude)
        <div class="mb-12 bg-emerald-600 rounded-[40px] p-10 text-white relative overflow-hidden shadow-2xl">
            <div class="relative z-10">
                <h2 class="text-3xl font-bold mb-4">Find fresh products near you!</h2>
                <p class="text-emerald-100 max-w-lg mb-8 font-medium">Set your location to discover farms within walking or short driving distance. Support your neighbors and get fresher food.</p>
                <div class="flex gap-4">
                    <button @click="$dispatch('open-map', { addressId: 'loc_addr', latId: 'loc_lat', lngId: 'loc_lng' })" 
                            class="bg-white text-emerald-700 px-8 py-4 rounded-2xl font-bold hover:bg-emerald-50 transition-all flex items-center gap-2">
                        📍 Set Location
                    </button>
                </div>
            </div>
            <div class="absolute right-0 bottom-0 opacity-20 scale-150 translate-y-1/4 translate-x-1/4">
                <span class="text-[200px]">🌽</span>
            </div>
            
            <!-- Hidden form for location update -->
            <form id="location-form" action="{{ route('buyer.location.update') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="address" id="loc_addr" @change="$el.form.submit()">
                <input type="hidden" name="latitude" id="loc_lat">
                <input type="hidden" name="longitude" id="loc_lng">
            </form>
        </div>
    @endif

    <!-- Header Area -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-12">
        <div>
            <h1 class="text-4xl font-bold text-gray-900 tracking-tight">Fresh from the Farm</h1>
            <div class="flex items-center gap-3 mt-2">
                <p class="text-gray-500 font-medium">
                    @if(auth()->check() && auth()->user()->location)
                        📍 Near {{ auth()->user()->location }}
                    @else
                        Supporting local farmers in your area
                    @endif
                </p>
                @if(auth()->check() && auth()->user()->location)
                    <button @click="$dispatch('open-map', { addressId: 'loc_addr', latId: 'loc_lat', lngId: 'loc_lng' })" class="text-[10px] font-bold text-emerald-600 uppercase tracking-widest hover:underline">Change</button>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-4 w-full md:w-auto">
            <div class="relative flex-1 md:w-80">
                <input type="text" x-model="search" @input.debounce.500ms="fetchProducts()" placeholder="Search products..." class="w-full pl-12 pr-6 py-4 rounded-3xl bg-white border-gray-100 shadow-sm focus:ring-2 focus:ring-emerald-500 transition-all font-medium">
                <span class="absolute left-5 top-1/2 -translate-y-1/2 text-gray-400">🔍</span>
            </div>
            <button @click="showFilters = true" class="p-4 bg-white rounded-2xl shadow-sm border border-gray-100 relative group hover:bg-emerald-50 transition-all">
                <span>⚙️</span>
                <template x-if="activeFiltersCount > 0">
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-emerald-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center border-2 border-white" x-text="activeFiltersCount"></span>
                </template>
            </button>
        </div>
    </div>

    <!-- Discovery Radius Selector (Desktop only inline, mobile in filters) -->
    @if(auth()->check() && auth()->user()->default_latitude)
    <div class="hidden md:flex items-center gap-6 mb-8 bg-white p-6 rounded-[32px] border border-gray-100 shadow-sm">
        <span class="text-sm font-bold text-gray-400 uppercase tracking-widest">Discovery Radius:</span>
        <div class="flex bg-gray-100 p-1 rounded-2xl">
            @foreach(['5', '10', '20', '50', 'any'] as $r)
                <button @click="radius = '{{ $r }}'; fetchProducts()" 
                        :class="radius === '{{ $r }}' ? 'bg-white shadow-sm text-emerald-700' : 'text-gray-500 hover:text-gray-700'"
                        class="px-6 py-2 rounded-xl text-xs font-bold transition-all">
                    {{ $r === 'any' ? 'Any' : $r . 'km' }}
                </button>
            @endforeach
        </div>
        
        <div class="ml-auto flex items-center gap-3">
            <span class="text-sm font-bold text-gray-400 uppercase tracking-widest">Sort by:</span>
            <select x-model="sort" @change="fetchProducts()" class="bg-gray-50 border-none rounded-xl text-xs font-bold focus:ring-emerald-500">
                <option value="latest">Latest First</option>
                <option value="nearest">Nearest First</option>
            </select>
        </div>
    </div>
    @endif

    <!-- Product Grid Container -->
    <div id="product-grid-container" :class="loading ? 'opacity-50 transition-opacity' : ''">
        @include('buyer.partials.product-grid', ['products' => $products])
    </div>

    <!-- Filters Sidebar (Slide-over) -->
    <div x-show="showFilters" class="fixed inset-0 z-50 overflow-hidden" style="display: none;">
        <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" @click="showFilters = false"></div>
        <div class="absolute inset-y-0 right-0 max-w-xs w-full bg-white shadow-2xl p-8 transform transition-transform" x-show="showFilters" x-transition:enter="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="translate-x-0" x-transition:leave-end="translate-x-full">
            <div class="flex justify-between items-center mb-8">
                <h3 class="text-2xl font-bold">Filters</h3>
                <button @click="showFilters = false" class="text-gray-400 text-2xl">×</button>
            </div>

            <div class="space-y-8">
                @if(auth()->check() && auth()->user()->default_latitude)
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-3">Discovery Radius</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach(['5', '10', '20', '50', 'any'] as $r)
                            <button @click="radius = '{{ $r }}'; fetchProducts()" 
                                    :class="radius === '{{ $r }}' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-500'"
                                    class="py-3 rounded-xl text-xs font-bold transition-all">
                                {{ $r === 'any' ? 'Any Distance' : $r . 'km' }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif

                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-3">Category</label>
                    <div class="space-y-3">
                        @foreach(['Vegetables', 'Fruits', 'Dairy', 'Grains', 'Eggs', 'Meat'] as $cat)
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <input type="checkbox" x-model="categories" value="{{ $cat }}" @change="fetchProducts()" class="w-5 h-5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="text-sm font-medium text-gray-600 group-hover:text-emerald-600">{{ $cat }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <button @click="resetFilters()" class="w-full py-4 text-emerald-600 font-bold text-sm hover:underline">Reset All Filters</button>
            </div>
        </div>
    </div>
</div>

<x-map-picker addressFieldId="loc_addr" latFieldId="loc_lat" lngFieldId="loc_lng" />

@push('scripts')
<script>
function buyerDashboard() {
    return {
        showFilters: false,
        search: '',
        categories: [],
        radius: '{{ $radius }}',
        sort: 'latest',
        loading: false,
        activeFiltersCount: 0,
        
        fetchProducts() {
            this.loading = true;
            this.activeFiltersCount = this.categories.length + (this.radius !== 'any' ? 1 : 0) + (this.sort !== 'latest' ? 1 : 0);
            
            let params = new URLSearchParams({
                search: this.search,
                radius: this.radius,
                sort: this.sort,
            });
            this.categories.forEach(c => params.append('category[]', c));

            fetch(`{{ route('buyer.dashboard') }}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.text())
            .then(html => {
                document.getElementById('product-grid-container').innerHTML = html;
                this.loading = false;
            });
        },

        resetFilters() {
            this.search = '';
            this.categories = [];
            this.radius = '10';
            this.sort = 'latest';
            this.fetchProducts();
        }
    }
}
</script>
@endpush
@endsection
