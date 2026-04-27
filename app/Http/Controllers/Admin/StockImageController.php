<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductStockImage;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class StockImageController extends Controller
{
    public function index()
    {
        $images = ProductStockImage::with('category')->latest()->get();
        $categories = ProductCategory::all();
        return view('admin.stock-images.index', compact('images', 'categories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        ProductCategory::create(['name' => $request->name]);
        return redirect()->back()->with('success', 'Category created.');
    }

    public function destroyCategory(ProductCategory $category)
    {
        $category->delete();
        return redirect()->back()->with('success', 'Category deleted.');
    }

    public function storeImage(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:product_categories,id',
            'image' => 'required|image|max:2048',
            'alt_text' => 'nullable|string|max:255'
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('stock_images', 'public');
            ProductStockImage::create([
                'category_id' => $request->category_id,
                'file_path' => $path,
                'thumbnail_path' => $path,
                'alt_text' => $request->alt_text,
                'is_active' => true,
                'display_order' => 0
            ]);
            return redirect()->back()->with('success', 'Image uploaded.');
        }
        return redirect()->back()->with('error', 'Upload failed.');
    }

    public function destroyImage(ProductStockImage $image)
    {
        if (Storage::disk('public')->exists($image->file_path)) {
            Storage::disk('public')->delete($image->file_path);
        }
        $image->delete();
        return redirect()->back()->with('success', 'Image deleted.');
    }
}
