<?php

use App\Http\Controllers\ExpressController;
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

Route::controller(ShopifyController::class)->group(function () {
    Route::post('/payment', 'payment')->name('shopify.payment');
    Route::post('/refund', 'refund')->name('shopify.refund');
    Route::middleware('verify.quidkey.webhook')->group(function () {
        Route::post('/refund/status', 'refundComplete')->name('shopify.refund.complete');
        Route::post('/payment/complete', 'complete')->name('shopify.complete');
    });
});

Route::post('/express', [ExpressController::class, 'payment'])
    ->middleware(['verify.shopify.request'])
    ->name('payment.express.success');

Route::prefix('/webhooks')
     ->middleware(['auth.webhook'])
     ->controller(WebhooksController::class)
     ->group(function () {
         Route::post('/customers/data_request', 'index')->name('shopify.webhooks.c.data');
         Route::post('/customers/redact', 'index')->name('shopify.webhooks.c.redact');
         Route::post('/shop/redact', 'index')->name('shopify.webhooks.s.redact');
     });
