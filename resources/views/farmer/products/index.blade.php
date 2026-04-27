@extends('layouts.farmer')

@section('content')
<div x-data="productManager()">
    <div class="flex justify-between items-center mb-8">
        <h2 class="text-2xl font-bold text-gray-900">{{ __('farmer.dashboard.products') }}</h2>
        <button @click="openModal()" class="bg-emerald-600 text-white px-6 py-3 rounded-full font-bold shadow-lg active:scale-95 transition-all text-sm">+ {{ __('farmer.products.add') }}</button>
    </div>

    <!-- Product Grid -->
    <div class="grid grid-cols-2 gap-4">
        @foreach($products as $product)
            <div class="bg-white rounded-[24px] p-3 shadow-sm border border-gray-100 flex flex-col">
                <div class="relative h-32 rounded-[20px] overflow-hidden mb-3">
                    <img src="{{ Storage::url($product->image_path) }}" class="w-full h-full object-cover">
                    @if($product->voice_path)
                        <button class="absolute top-2 right-2 w-8 h-8 bg-black/50 backdrop-blur-sm rounded-full text-white text-xs flex items-center justify-center">🔊</button>
                    @endif
                </div>
                <h3 class="font-bold text-gray-900 text-sm truncate">{{ $product->name }}</h3>
                <p class="text-emerald-600 font-bold text-xs mb-3">KES {{ number_format($product->price) }} / {{ $product->unit }}</p>
                
                <div class="mt-auto flex justify-between items-center border-t pt-3">
                    <form action="{{ route('farmer.products.toggle', $product) }}" method="POST">
                        @csrf
                        <button type="submit" class="flex items-center gap-1">
                            <div class="w-8 h-4 rounded-full relative transition-colors duration-200 {{ $product->available ? 'bg-emerald-500' : 'bg-gray-300' }}">
                                <div class="absolute top-0.5 left-0.5 bg-white w-3 h-3 rounded-full transition-transform duration-200 {{ $product->available ? 'translate-x-4' : '' }}"></div>
                            </div>
                        </button>
                    </form>
                    <span class="text-[9px] font-bold {{ $product->available ? 'text-emerald-500' : 'text-gray-400' }} uppercase">
                        {{ $product->available ? __('farmer.products.available') : __('farmer.products.unavailable') }}
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Add Product Modal -->
    <div x-show="showModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-sm" style="display: none;">
        <div @click.away="closeModal()" class="bg-white w-full max-w-lg rounded-t-[40px] sm:rounded-[40px] p-8 shadow-2xl overflow-y-auto max-h-[90vh]">
            <div class="flex justify-between items-center mb-8">
                <h3 class="text-2xl font-bold">{{ __('farmer.products.add') }}</h3>
                <button @click="closeModal()" class="text-gray-400 text-3xl">×</button>
            </div>

            <form action="{{ route('farmer.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                
                <!-- Category Selection -->
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Category</label>
                    <select name="category_id" x-model="selectedCategoryId" @change="loadStockImages" class="w-full px-6 py-4 rounded-2xl bg-gray-100 border-none text-lg font-bold" required>
                        <option value="">Select Category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Picture Selection -->
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Product Picture</label>
                    
                    <!-- Stock Image Gallery -->
                    <div x-show="stockImages.length > 0" class="grid grid-cols-3 gap-3 mb-4 max-h-48 overflow-y-auto no-scrollbar p-1">
                        <template x-for="img in stockImages" :key="img.id">
                            <div @click="selectStockImage(img)" 
                                 :class="selectedStockImageId === img.id ? 'ring-4 ring-emerald-500 scale-95' : 'opacity-70'"
                                 class="relative aspect-square rounded-xl overflow-hidden cursor-pointer transition-all">
                                <img :src="img.thumbnail_url" class="w-full h-full object-cover">
                                <div x-show="selectedStockImageId === img.id" class="absolute inset-0 bg-emerald-500/20 flex items-center justify-center">
                                    <span class="text-white text-xl">✅</span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <input type="hidden" name="stock_image_id" :value="selectedStockImageId">

                    <!-- Manual Upload Fallback -->
                    <div x-show="selectedCategoryId" class="flex items-center gap-4 mb-4">
                        <div class="h-px bg-gray-100 flex-1"></div>
                        <span class="text-[10px] font-bold text-gray-300 uppercase">OR</span>
                        <div class="h-px bg-gray-100 flex-1"></div>
                    </div>

                    <div class="relative h-32 bg-gray-100 rounded-3xl border-2 border-dashed border-gray-300 flex flex-col items-center justify-center gap-2 cursor-pointer hover:bg-gray-50 overflow-hidden"
                         :class="selectedStockImageId ? 'opacity-50 grayscale' : ''">
                        <input type="file" name="image" @change="previewImage" class="absolute inset-0 opacity-0 cursor-pointer" :required="!selectedStockImageId">
                        <template x-if="!imagePreview">
                            <div class="text-center">
                                <span class="text-2xl block mb-1">📷</span>
                                <span class="text-gray-400 text-[10px] font-bold uppercase tracking-wider">Upload Own Photo</span>
                            </div>
                        </template>
                        <template x-if="imagePreview">
                            <img :src="imagePreview" class="w-full h-full object-cover">
                        </template>
                    </div>
                </div>

                <!-- Product Name -->
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">{{ __('farmer.products.name') }}</label>
                    <select name="name" x-model="selectedName" class="w-full px-6 py-4 rounded-2xl bg-gray-100 border-none text-lg font-bold" required>
                        <option value="Tomatoes">Tomatoes</option>
                        <option value="Maize">Maize</option>
                        <option value="Beans">Beans</option>
                        <option value="Milk">Milk</option>
                        <option value="Eggs">Eggs</option>
                        <option value="Cabbage">Cabbage</option>
                        <option value="Onions">Onions</option>
                        <option value="Potatoes">Potatoes</option>
                        <option value="Other">Other</option>
                    </select>
                    <input x-show="selectedName === 'Other'" type="text" name="other_name" placeholder="Type name here..." class="mt-3 w-full px-6 py-4 rounded-2xl bg-gray-100 border-none text-lg">
                </div>

                <!-- Price & Unit -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-2">{{ __('farmer.products.price') }}</label>
                        <input type="number" name="price" class="w-full px-6 py-4 rounded-2xl bg-gray-100 border-none text-lg font-bold" placeholder="50" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-2">{{ __('farmer.products.unit') }}</label>
                        <select name="unit" class="w-full px-6 py-4 rounded-2xl bg-gray-100 border-none text-lg font-bold">
                            @foreach(['kg', 'piece', 'bunch', 'litre', 'tray', 'bag'] as $u)
                                <option value="{{ $u }}">{{ $u }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full bg-emerald-600 text-white py-5 rounded-[24px] font-bold text-xl shadow-xl active:scale-95 transition-all">
                    {{ __('farmer.products.save') }}
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function productManager() {
    return {
        showModal: false,
        selectedName: 'Tomatoes',
        imagePreview: null,
        selectedCategoryId: '',
        stockImages: [],
        selectedStockImageId: '',
        openModal() { this.showModal = true; },
        closeModal() { 
            this.showModal = false; 
            this.imagePreview = null; 
            this.selectedStockImageId = '';
            this.stockImages = [];
            this.selectedCategoryId = '';
        },
        previewImage(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.selectedStockImageId = ''; // Clear stock image if uploading own
            const reader = new FileReader();
            reader.onload = (e) => { this.imagePreview = e.target.result; };
            reader.readAsDataURL(file);
        },
        async loadStockImages() {
            if (!this.selectedCategoryId) {
                this.stockImages = [];
                return;
            }
            try {
                const response = await fetch(`/api/stock-images/by-category/${this.selectedCategoryId}`);
                this.stockImages = await response.json();
            } catch (error) {
                console.error('Failed to load stock images', error);
            }
        },
        selectStockImage(img) {
            this.selectedStockImageId = img.id;
            this.imagePreview = null; // Clear manual upload preview if selecting stock
        }
    }
}
</script>
@endpush
@endsection
