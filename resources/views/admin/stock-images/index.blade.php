@extends('layouts.admin')

@section('breadcrumb', 'Stock Images')

@section('content')
<div class="max-w-7xl mx-auto py-4">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Product Image Repository</h1>
            <p class="text-gray-500 mt-1">Manage high-quality stock images for farmers.</p>
        </div>
        <div class="flex gap-4">
            <button onclick="document.getElementById('category-modal').classList.remove('hidden')" class="bg-white border border-gray-200 text-gray-700 px-6 py-3 rounded-2xl font-bold hover:bg-gray-50 transition-all shadow-sm">
                + New Category
            </button>
            <button onclick="document.getElementById('image-modal').classList.remove('hidden')" class="bg-slate-900 text-white px-6 py-3 rounded-2xl font-bold hover:bg-black transition-all shadow-lg">
                + Upload Stock Image
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-xl mb-6">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6">
            {{ session('error') }}
        </div>
    @endif

    <div class="space-y-12">
        @forelse($categories as $category)
            <div class="bg-white rounded-[32px] shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-8 py-6 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                    <div class="flex items-center gap-4">
                        <h2 class="text-xl font-bold text-gray-900">{{ $category->name }}</h2>
                        <span class="bg-white px-3 py-1 rounded-full text-xs font-bold text-gray-500 border border-gray-200">
                            {{ $category->stockImages->count() }} Images
                        </span>
                    </div>
                    <form action="{{ route('admin.stock-images.category.destroy', $category) }}" method="POST" onsubmit="return confirm('Delete this category?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-400 hover:text-red-600 text-sm font-medium transition-colors">Delete Category</button>
                    </form>
                </div>
                <div class="p-8">
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6">
                        @forelse($category->stockImages as $image)
                            <div class="group relative">
                                <div class="aspect-square rounded-2xl overflow-hidden bg-gray-100 border border-gray-100 shadow-sm">
                                    <img src="{{ Storage::url($image->file_path) }}" alt="{{ $image->alt_text }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                </div>
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity rounded-2xl flex items-center justify-center">
                                    <form action="{{ route('admin.stock-images.image.destroy', $image) }}" method="POST" onsubmit="return confirm('Delete this image?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-white text-red-600 p-3 rounded-full shadow-xl hover:scale-110 transition-transform">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                                <p class="mt-2 text-xs text-gray-400 truncate">{{ $image->alt_text ?? 'No alt text' }}</p>
                            </div>
                        @empty
                            <div class="col-span-full py-12 text-center border-2 border-dashed border-gray-100 rounded-[32px]">
                                <p class="text-gray-400">No images in this category yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-20 bg-white rounded-[40px] border border-gray-100 shadow-sm">
                <div class="text-64 mb-6">🖼️</div>
                <h3 class="text-xl font-bold text-gray-900">No categories found</h3>
                <p class="text-gray-500 mt-2">Create your first category to start uploading stock images.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- Category Modal -->
<div id="category-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden p-6">
    <div class="bg-white rounded-[40px] w-full max-w-md shadow-2xl p-10 animate-in fade-in zoom-in duration-300">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">New Category</h2>
        <form action="{{ route('admin.stock-images.category.store') }}" method="POST" class="space-y-6">
            @csrf
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Category Name</label>
                <input type="text" name="name" placeholder="e.g. Tomatoes" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all" required>
            </div>
            <div class="flex gap-4">
                <button type="button" onclick="this.closest('#category-modal').classList.add('hidden')" class="flex-1 px-6 py-4 rounded-2xl font-bold text-gray-500 hover:bg-gray-50 transition-all">Cancel</button>
                <button type="submit" class="flex-1 bg-slate-900 text-white px-6 py-4 rounded-2xl font-bold hover:bg-black transition-all shadow-lg">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Image Modal -->
<div id="image-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden p-6">
    <div class="bg-white rounded-[40px] w-full max-w-lg shadow-2xl p-10 animate-in fade-in zoom-in duration-300">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Upload Stock Image</h2>
        <form action="{{ route('admin.stock-images.image.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Category</label>
                <select name="category_id" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Image File</label>
                <input type="file" name="image" accept="image/*" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all" required>
                <p class="text-xs text-gray-400 mt-2">Max 2MB. Use high quality JPG or PNG.</p>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Alt Text (Optional)</label>
                <input type="text" name="alt_text" placeholder="e.g. Red ripe organic tomatoes" class="w-full px-6 py-4 rounded-2xl bg-gray-50 border-gray-100 focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all">
            </div>
            <div class="flex gap-4 pt-4">
                <button type="button" onclick="this.closest('#image-modal').classList.add('hidden')" class="flex-1 px-6 py-4 rounded-2xl font-bold text-gray-500 hover:bg-gray-50 transition-all">Cancel</button>
                <button type="submit" class="flex-1 bg-slate-900 text-white px-6 py-4 rounded-2xl font-bold hover:bg-black transition-all shadow-lg">Upload Image</button>
            </div>
        </form>
    </div>
</div>

@endsection
