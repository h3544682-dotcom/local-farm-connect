<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductStockImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'file_path',
        'thumbnail_path',
        'alt_text',
        'is_active',
        'display_order',
    ];

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }
}
