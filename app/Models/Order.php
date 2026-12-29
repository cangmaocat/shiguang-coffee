<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_no', 'user_id', 'store_id', 'pickup_code', 'pickup_date', 'pickup_time', 'note', 'invoice_title',
        'payment_method', 'subtotal', 'discount', 'packing_fee', 'total', 'status', 'user_coupon_id',
        'paid_at', 'completed_at', 'is_reviewed', 'after_sale_status',
    ];
    protected $casts = [
        'subtotal' => 'float', 'discount' => 'float', 'packing_fee' => 'float', 'total' => 'float',
        'is_reviewed' => 'boolean', 'paid_at' => 'datetime', 'completed_at' => 'datetime',
    ];
    public function user() { return $this->belongsTo(User::class); }
    public function store() { return $this->belongsTo(Store::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function userCoupon() { return $this->belongsTo(UserCoupon::class); }
}
