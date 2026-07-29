<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FoodSearchController;
use App\Http\Controllers\Api\GoogleAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ─── Autenticación ──────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    // Rutas públicas
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::get('/google/redirect', [GoogleAuthController::class, 'redirectToGoogle']);
    Route::get('/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

    // Rutas protegidas (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/email/verify', [AuthController::class, 'verifyEmail']);
    });
});

// Perfil de usuario autenticado
Route::middleware('auth:sanctum')->get('/user', [AuthController::class, 'user']);

// ─── Alimentos / OpenFoodFacts ──────────────────────────────────────────────
Route::prefix('foods')->group(function () {
    Route::get('/barcode/{barcode}', [FoodSearchController::class, 'showByBarcode']);
    Route::get('/search', [FoodSearchController::class, 'search']);
});
