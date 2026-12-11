<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'amount',
        'method',
        'trx_id',
        'status',
        'access_note',
        'access_email',
        'access_password',
        'access_file',
        'access_file_name',
    ];

    public function user() { return $this->belongsTo(User::class); }

    public function product() { return $this->belongsTo(Product::class); }
}
