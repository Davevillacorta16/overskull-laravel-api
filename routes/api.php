<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::apiResource('categories', CategoryController::class);
Route::get('products/stats', [ProductController::class, 'stats'])->name('products.stats');
Route::apiResource('products', ProductController::class);
