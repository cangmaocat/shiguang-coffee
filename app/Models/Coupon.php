<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'title', 'type', 'value', 'min_order', 'max_discount', 'product_id',
        'description', 'valid_until', 'is_claimable', 'is_active',
    ];
    protected $casts = [
        'value' => 'float', 'min_order' => 'float', 'max_discount' => 'float',
        'is_claimable' => 'boolean', 'is_active' => 'boolean', 'valid_until' => 'date',
    ];
    public function userCoupons() { return $this->hasMany(UserCoupon::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
