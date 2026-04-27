@extends('layouts.admin')

@section('breadcrumb', 'Products')

@section('content')
<div class="max-w-7xl mx-auto py-4">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Manage Products</h1>
            <p class="text-gray-500 mt-1">Assign stock images and monitor product availability.</p>
        </div>
    </div>

    <div class="bg-white rounded-[32px] shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100">
                    <th class="px-8 py-6 text-xs font-bold text-gray-400 uppercase tracking-wider">Product</th>
                    <th class="px-8 py-6 text-xs font-bold text-gray-400 uppercase tracking-wider">Farmer</th>
                    <th class="px-8 py-6 text-xs font-bold text-gray-400 uppercase tracking-wider">Stock Image</th>
                    <th class="px-8 py-6 text-xs font-bold text-gray-400 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($products as $product)
                <tr>
                    <td class="px-8 py-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-gray-100 overflow-hidden border border-gray-200">
                                @if($product->stockImage)
                                    <img src="{{ Storage::url($product->stockImage->file_path) }}" class="w-full h-full object-cover">
                                @elseif($product->image_path)
                                    <img src="{{ Storage::url($product->image_path) }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-400">📦</div>
                                @endif
                            </div>
                            <div>
                                <p class="font-bold text-gray-900">{{ $product->name }}</p>
                                <p class="text-xs text-gray-400">{{ $product->productCategory->name ?? 'Uncategorized' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-8 py-6">
                        <p class="font-bold text-gray-700">{{ $product->farmer->name }}</p>
                        <p class="text-xs text-gray-400">{{ $product->farmer->phone }}</p>
                    </td>
                    <td class="px-8 py-6">
                        <form action="{{ route('admin.products.update', $product) }}" method="POST">
                            @csrf
                            <select name="stock_image_id" onchange="this.form.submit()" class="text-sm border-gray-200 rounded-lg focus:ring-slate-900">
                                <option value="">No Stock Image</option>
                                @foreach($stockImages as $img)
                                    <option value="{{ $img->id }}" {{ $product->stock_image_id == $img->id ? 'selected' : '' }}>
                                        {{ $img->category->name }} - {{ $img->alt_text ?? 'Image '.$img->id }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="px-8 py-6 text-right">
                        <form action="{{ route('farmer.products.toggle', $product) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold {{ $product->available ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-400' }}">
                                {{ $product->available ? 'AVAILABLE' : 'HIDDEN' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-8 py-6 bg-gray-50 border-t border-gray-100">
            {{ $products->links() }}
        </div>
    </div>
</div>
@endsection
