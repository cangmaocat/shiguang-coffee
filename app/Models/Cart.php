<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = ['user_id', 'note', 'coupon_mode', 'user_coupon_id', 'invoice_title'];
    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(CartItem::class)->orderBy('id'); }
}
