<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PembayaranController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('bookings', BookingController::class);

    Route::get('/bookings/{booking}/pembayaran', [PembayaranController::class, 'index']);
    Route::post('/bookings/{booking}/pembayaran', [PembayaranController::class, 'store']);
});
