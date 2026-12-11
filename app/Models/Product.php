<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'days',
        'active',
        'category',
        'image',
        'old_price',
        'badge',
        'is_featured',
        'is_flash_deal',
        'rating',
        'reviews_count',
        'default_access_email',
        'default_access_password',
        'default_access_note',
        'default_access_file',
        'default_access_file_name',
    ];

    protected $hidden = [
        'default_access_email',
        'default_access_password',
        'default_access_note',
        'default_access_file',
    ];

    protected $casts = [
        'active' => 'boolean',
        'is_featured' => 'boolean',
        'is_flash_deal' => 'boolean',
    ];

    public function orders() { return $this->hasMany(Order::class); }
}
