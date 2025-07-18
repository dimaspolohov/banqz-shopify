<?php

use App\Http\Controllers\ExpressController;
use App\Http\Controllers\ShopifyController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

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
     });

Route::match(
    ['GET', 'POST'],
    '/authenticate',
    [AuthController::class, 'authenticate']
)->name('authenticate');

Route::post('/store', [ShopifyController::class, 'store'])->name('shopify.store');
Route::get('/payment/{payment}/success', [ShopifyController::class, 'success'])->name('payment.success');
Route::get('/payment/express/{payment}/success', [ExpressController::class, 'success'])->name('payment.express.success');
