<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::apiResource('leads', LeadController::class)->only(['index', 'store']);

    Route::apiResource('bookings', BookingController::class)->only(['index', 'store', 'show']);
    Route::patch('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
});
