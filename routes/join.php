<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\JoinController;
use Illuminate\Support\Facades\Route;

Route::get('/about-us', [JoinController::class, 'about_us']);
Route::get('/join-as-driver', [JoinController::class, 'joinAsDriver']);
Route::get('/join-as-investor', [JoinController::class, 'joinAsInvestor']);
Route::get('/join-as-partner', [JoinController::class, 'joinAsPartner']);
Route::get('/join-as-worker', [JoinController::class, 'joinAsWorker']);
Route::get('/join-as-kaidha-service', [JoinController::class, 'joinAsKaidhaService']);
Route::get('/privacy-policy', [JoinController::class, 'privacy_policy']);
Route::get('/account-deletion', [HomeController::class, 'account_deletion']);
Route::get('/data-deletion', [HomeController::class, 'data_deletion']);
Route::get('/refund-policy', [JoinController::class, 'refund_policy']);
Route::get('/cancelation-policy', [JoinController::class, 'cancelation_policy']);
Route::get('/shipping-policy', [JoinController::class, 'shipping_policy']);
Route::get('/terms-and-conditions', [JoinController::class, 'terms_and_conditions']);
Route::get('/qaidha-terms', [JoinController::class, 'qaidha_terms']);
Route::get('/jobs', [JoinController::class, 'jobs']);
Route::get('/fqa', [JoinController::class, 'fqa']);
Route::get('/islamic-sharia', [JoinController::class, 'islamic_sharia']);
Route::get('/customer-declarations', [JoinController::class, 'customer_declarations']);
// Route::get('/contact-us', [JoinController::class, 'contact_us']);
Route::get('/repoer-violations', [JoinController::class, 'repoer_violations']);
