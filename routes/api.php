<?php

use App\Http\Controllers\WebhooksController;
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
Route::post('/refund', [ShopifyController::class, 'refund'])->name('shopify.refund');
Route::post('/refund/status', [ShopifyController::class, 'refundComplete'])->name('shopify.refund.complete');
Route::post('/payment/complete', [ShopifyController::class, 'complete'])->name('shopify.complete');

Route::prefix('/webhooks')
     ->middleware(['auth.webhook'])
     ->controller(WebhooksController::class)
     ->group(function () {
         Route::post('/customers/data_request', 'index')->name('shopify.webhooks.c.data');
         Route::post('/customers/redact', 'index')->name('shopify.webhooks.c.redact');
         Route::post('/shop/redact', 'index')->name('shopify.webhooks.s.redact');
     });
