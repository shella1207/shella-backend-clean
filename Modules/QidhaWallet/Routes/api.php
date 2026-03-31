<?php

use Illuminate\Support\Facades\Route;
use Modules\QidhaWallet\Http\Controllers\Api\QidhaWalletController;
use Modules\QidhaWallet\Http\Controllers\Api\QidhaWalletAnalyticsController;
use Modules\QidhaWallet\Http\Controllers\Api\QidhaWalletTransctionController;
use Modules\QidhaWallet\Http\Controllers\Api\NafathAuthController;

/*
|--------------------------------------------------------------------------
| Qidha Wallet API Routes
|--------------------------------------------------------------------------
|
| Routes for Qidha Wallet module API endpoints
| All routes are prefixed with /api (via RouteServiceProvider)
|
*/

Route::prefix('qidha-wallet')->middleware('apiGuestCheck')->group(function () {
    
    // Wallet info - controller checks auth, apiGuestCheck sets user if token valid
    Route::get('get-wallet', [QidhaWalletController::class, 'getWallet']);
    
    // Contract PDFs - controller checks auth, apiGuestCheck sets user if token valid
    Route::get('contract-pdf', [QidhaWalletController::class, 'contractPdf']);
    Route::get('signed-pdf', [QidhaWalletController::class, 'getSignedPdf']);
    
    // Wallet creation
    Route::post('/store', [QidhaWalletController::class, 'store']);
    
    Route::delete('{wallet}/delete', [QidhaWalletController::class, 'destroy']);

    // Transaction operations
    Route::post('credit', [QidhaWalletTransctionController::class, 'credit']);
    Route::post('debit', [QidhaWalletTransctionController::class, 'debit']);

    // Nafath authentication routes
    Route::post('/nafath/initiate', [NafathAuthController::class, 'initiate']);
    Route::post('/nafath/sign', [NafathAuthController::class, 'sign']);
    Route::post('/nafath/checkStatus', [NafathAuthController::class, 'checkStatus']);

    // Analytics API endpoints
    Route::get('/transactions', [QidhaWalletAnalyticsController::class, 'getTransactions']);
    Route::get('/analytics/summary', [QidhaWalletAnalyticsController::class, 'getAnalyticsSummary']);
    Route::get('/due-payments', [QidhaWalletAnalyticsController::class, 'getDuePayments']);
    Route::get('/payment-history', [QidhaWalletAnalyticsController::class, 'getPaymentHistory']);
    Route::get('/spending-categories', [QidhaWalletAnalyticsController::class, 'getSpendingCategories']);
    Route::get('/monthly-trends', [QidhaWalletAnalyticsController::class, 'getMonthlyTrends']);
    Route::get('/salary-day', [QidhaWalletAnalyticsController::class, 'getSalaryDay']);
});

// Routes outside the prefix group
Route::get('qidha-wallet/top-selling-products-with-category', [QidhaWalletController::class, 'topSellingProductsWithCategory']);

// Nafath callback (webhook - no auth required)
Route::post('qidha-wallet/nafath/callback', [NafathAuthController::class, 'callback'])->name('nafath.callback');
