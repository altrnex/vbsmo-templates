<?php

use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::controller(ShopController::class)->name('shop.')->group(function () {
    Route::get('/shop', 'catalogue')->name('catalogue');
    Route::get('/shop/{slug}', 'product')->name('product');
    Route::get('/cart', 'cart')->name('cart');
    Route::post('/cart/{product}', 'add')->name('add');
    Route::delete('/cart/{product}', 'remove')->name('remove');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::post('/checkout', 'place')->name('place');
    Route::get('/order/{token}', 'receipt')->whereUuid('token')->name('receipt');
});
