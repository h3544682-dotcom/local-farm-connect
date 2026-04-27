<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductStockImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StockImageController extends Controller
{
    public function byCategory($categoryId)
    {
        $images = ProductStockImage::where('category_id', $categoryId)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(function ($image) {
                return [
                    'id' => $image->id,
                    'thumbnail_url' => Storage::url($image->thumbnail_path),
                    'file_url' => Storage::url($image->file_path),
                    'alt_text' => $image->alt_text,
                ];
            });

        return response()->json($images);
    }
}
