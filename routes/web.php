<?php

use App\Http\Controllers\ShopifyController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::prefix('/')
     ->middleware(['verify.shopify.custom'])
     ->controller(ShopifyController::class)
     ->group(function () {
         Route::get('', 'index')->name('home');
         Route::post('store', 'store')->name('shopify.store');
     });

Route::post('/payment_methods', [ShopifyController::class, 'methods']);
Route::get('/payment/{id}/success', [ShopifyController::class, 'success'])->name('payment.success');
Route::get('/payment/{id}/failed', [ShopifyController::class, 'failed'])->name('payment.failed');
