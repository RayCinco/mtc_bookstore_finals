<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'price',
        'original_price',
        'category',
        'rating',
        'image',
        'description',
        'sizes',
        'quantity',
    ];

    protected $casts = [
        'price' => 'double',
        'original_price' => 'double',
        'rating' => 'double',
        'sizes' => 'array',
        'quantity' => 'integer',
    ];
}
