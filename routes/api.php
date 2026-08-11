<?php

use App\Http\Controllers\Api\TorobOrderController;
use App\Http\Controllers\Api\TorobProductController;
use App\Http\Middleware\TorobJwtAuth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Torob Integration API
|--------------------------------------------------------------------------
|
| Torob Product Sync v3   -> POST /torob_api/v3/products
| Torob Order Tracking    -> GET  /torob/v1/orders
|
| Both endpoints are protected with EdDSA JWT validation (X-Torob-Token).
| The hostname in the token's `aud` claim must match the request Host header.
|
*/

Route::prefix('torob_api/v3')->middleware([TorobJwtAuth::class])->group(function () {
    Route::post('/products', [TorobProductController::class, 'index']);
});

Route::prefix('torob/v1')->middleware([TorobJwtAuth::class])->group(function () {
    Route::get('/orders', [TorobOrderController::class, 'index']);
});