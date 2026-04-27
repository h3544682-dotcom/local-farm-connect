<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;
    
    protected static function booted()
    {
        static::created(function ($product) {
            if (!$product->stock_image_id && $product->category_id) {
                // Try to find a stock image in the same category
                $stockImage = ProductStockImage::where('category_id', $product->category_id)
                    ->where('is_active', true)
                    ->inRandomOrder()
                    ->first();
                
                if ($stockImage) {
                    $product->update(['stock_image_id' => $stockImage->id]);
                }
            }
        });
    }

    protected $fillable = [
        'farmer_id',
        'name',
        'description',
        'price',
        'unit',
        'quantity',
        'category',
        'category_id',
        'stock_image_id',
        'farm_id',
        'image_path',
        'voice_path',
        'is_featured',
        'available',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'available' => 'boolean',
    ];

    public function farmer()
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function productCategory()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function stockImage()
    {
        return $this->belongsTo(ProductStockImage::class, 'stock_image_id');
    }

    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }
}
