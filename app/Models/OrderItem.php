<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'name', 'image', 'spec_text', 'options', 'unit_price', 'qty', 'subtotal'];
    protected $casts = ['options' => 'array', 'unit_price' => 'float', 'qty' => 'integer', 'subtotal' => 'float'];
    public function order() { return $this->belongsTo(Order::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
