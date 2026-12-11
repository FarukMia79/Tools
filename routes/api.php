<?php

use App\Http\Controllers\ApiController as Api;
use Illuminate\Support\Facades\Route;

Route::post('/register', [Api::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [Api::class, 'login'])->middleware('throttle:5,1');
Route::post('/admin/login', [Api::class, 'adminLogin'])->middleware('throttle:5,1');
Route::get('/products', [Api::class, 'products']);
Route::get('/products/{product}', [Api::class, 'product']);
Route::get('/categories', [Api::class, 'categories']);
Route::get('/settings', [Api::class, 'settings']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [Api::class, 'logout']);
    Route::get('/orders', [Api::class, 'orders']);
    Route::post('/orders', [Api::class, 'order']);
    Route::get('/orders/{order}/download', [Api::class, 'downloadOrderFile']);
    Route::get('/admin', [Api::class, 'dashboard']);
    Route::post('/admin/orders/{order}', [Api::class, 'updateOrder']);
    Route::post('/admin/products', [Api::class, 'saveProduct']);
    Route::delete('/admin/products/{product}', [Api::class, 'deleteProduct']);
    Route::post('/admin/categories', [Api::class, 'saveCategory']);
    Route::delete('/admin/categories/{category}', [Api::class, 'deleteCategory']);
    Route::post('/admin/settings', [Api::class, 'saveSettings']);
});
