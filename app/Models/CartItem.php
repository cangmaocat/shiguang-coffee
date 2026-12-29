<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'spec_key', 'spec_text', 'options', 'qty', 'unit_price'];
    protected $casts = ['options' => 'array', 'qty' => 'integer', 'unit_price' => 'float'];
    public function cart() { return $this->belongsTo(Cart::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
