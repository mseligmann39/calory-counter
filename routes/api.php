<?php

use App\Http\Controllers\Api\FoodSearchController;
use App\Http\Controllers\Api\GoogleAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirectToGoogle']);
    Route::get('/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);
});

Route::prefix('foods')->group(function () {
    Route::get('/barcode/{barcode}', [FoodSearchController::class, 'showByBarcode']);
    Route::get('/search', [FoodSearchController::class, 'search']);
});
