<?php

use App\Http\Controllers\LandingPage\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Version 2
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group.
|
*/

Route::group(['namespace' => 'Api\V2'], function () {
    Route::post('ls-lib-update', 'LsLibController@lib_update');
});

Route::resource('landing-page', PageController::class);

// Home Unified BFF endpoint (public - no auth required)
Route::get('home-unified', [\App\Http\Controllers\Api\V2\HomeUnifiedController::class, 'index']);

// Checkout BFF endpoints (auth required)
Route::group(['prefix' => 'checkout', 'middleware' => 'auth:api'], function () {
    Route::get('store-summary', [\App\Http\Controllers\Api\V2\CheckoutController::class, 'storeSummary']);
});

// Slim endpoints for Flutter app optimization (84% payload reduction)
Route::group(['middleware' => 'localization'], function () {
    // Store Details Slim - Returns only 12-13 essential fields
    Route::get('stores/details-slim/{id}', [\App\Http\Controllers\Api\V2\StoreController::class, 'detailsSlim']);
    
    // Item Details Slim - Returns only 30-34 essential fields with conditional inclusion
    Route::get('items/details-slim/{id}', [\App\Http\Controllers\Api\V2\ItemController::class, 'detailsSlim']);
    
    // Cart List Slim - Returns only 29 essential fields per cart item
    Route::group(['prefix' => 'customer'], function () {
        Route::get('cart/list-slim', [\App\Http\Controllers\Api\V2\CartController::class, 'listSlim']);
    });
});
