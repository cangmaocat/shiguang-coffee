<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nickname', 'phone', 'password', 'avatar', 'points', 'balance',
        'growth_value', 'member_level', 'is_demo',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'points' => 'integer',
            'balance' => 'float',
            'growth_value' => 'integer',
            'is_demo' => 'boolean',
        ];
    }

    public function cart() { return $this->hasOne(Cart::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function userCoupons() { return $this->hasMany(UserCoupon::class); }
    public function favorites() { return $this->hasMany(Favorite::class); }
    public function addresses() { return $this->hasMany(Address::class); }
    public function searchHistories() { return $this->hasMany(SearchHistory::class); }
}
