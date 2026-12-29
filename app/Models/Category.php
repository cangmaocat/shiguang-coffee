<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['key', 'name', 'sort'];
    public function products() { return $this->hasMany(Product::class); }
}
