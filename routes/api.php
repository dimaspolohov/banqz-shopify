<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopifyController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/payment', [ShopifyController::class, 'payment'])->name('shopify.payment');
Route::post('/payment/customization', [ShopifyController::class, 'customization'])->name('shopify.customization');
Route::post('/refund', [ShopifyController::class, 'refund'])->name('shopify.refund');
Route::post('/payment/complete', [ShopifyController::class, 'complete'])->name('shopify.complete');
