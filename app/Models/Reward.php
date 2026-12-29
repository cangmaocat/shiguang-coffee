<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    protected $fillable = ['title', 'points_cost', 'coupon_id', 'sort', 'is_active'];
    protected $casts = ['points_cost' => 'integer', 'is_active' => 'boolean'];
    public function coupon() { return $this->belongsTo(Coupon::class); }
}
