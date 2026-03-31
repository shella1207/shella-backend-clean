<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\delegate\DashboardController;

Route::get('/badge', function(){
    return view('delegate-views.badge');
});

Route::group([ 'as' => 'delegate.'], function () {

    Route::group(['middleware' => ['delegate']], function () {
            Route::get('/', [DashboardController::class , 'index'])->name('dashboard');
            Route::get('/coupon/{id}/badge', [DashboardController::class, 'download'])->name('coupon.badge.download');
            

    });
});


