<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;



Route::get('/', [HomeController::class, 'index']);

// Authentication Routes
Route::get('/login/{login_url}', [LoginController::class, 'login'])->name('login');
Route::post('/login', [LoginController::class, 'submit'])->name('login_post');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

// Password Reset Routes
Route::get('/reset-password', [LoginController::class, 'reset_password_request'])->name('reset-password');
Route::post('/reset-password', [LoginController::class, 'reset_password_request'])->name('admin-reset-password');
Route::post('/vendor-reset-password', [LoginController::class, 'vendor_reset_password_request'])->name('vendor-reset-password');
Route::get('/password-reset', [LoginController::class, 'reset_password'])->name('password-reset');
Route::post('/password-reset-submit', [LoginController::class, 'reset_password_submit'])->name('reset-password-submit');
Route::post('/verify-otp', [LoginController::class, 'verify_token'])->name('verify-otp');

// Captcha Route
Route::get('/reload-captcha', [LoginController::class, 'reloadCaptcha'])->name('reload-captcha');

// Test route for verification items
Route::get('/aziz/tests', [TestController::class, 'showVerificationItems'])->name('aziz.tests');
Route::get('/aziz/tests/api', [TestController::class, 'getVerificationData'])->name('aziz.tests.api');

// Contact us route (for error pages)
Route::get('/contact-us', function () {
    return view('contact-us'); // or create a proper contact page
})->name('contact-us');