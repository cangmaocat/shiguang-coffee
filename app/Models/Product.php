<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'name_en', 'series', 'short_desc', 'description', 'price', 'image',
        'rating', 'rating_count', 'tag', 'fixed_spec', 'options', 'defaults', 'is_drink', 'is_menu',
        'is_addon', 'is_featured', 'is_active', 'sort',
    ];

    protected $casts = [
        'options' => 'array', 'defaults' => 'array', 'is_drink' => 'boolean', 'is_menu' => 'boolean',
        'is_addon' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean',
        'price' => 'float', 'rating' => 'float', 'rating_count' => 'integer',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function favorites() { return $this->hasMany(Favorite::class); }
}
