<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{media}', [MediaController::class, 'show']);

Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{user}', [UserController::class, 'show']);
Route::get('/users/{user}/collection', [UserController::class, 'collection']);
Route::middleware(['auth:api', 'role:user'])->group(function () {
    Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);
});

// Route guard frontend untuk halaman khusus role user
Route::get('/user/access', fn () => response()->json(['message' => 'OK']))
    ->middleware(['auth:api', 'role:user']);

// Protected authentication routes
Route::prefix('auth')->middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// Creator Studio: authentication is checked first, then creator role
Route::prefix('creator')->middleware(['auth:api', 'role:creator'])->group(function () {
    // Dipakai route guard frontend: 200 kalau boleh, 403 kalau role salah
    Route::get('/access', fn () => response()->json(['message' => 'OK']));
    Route::post('/media', [MediaController::class, 'store']);
    Route::match(['put', 'patch'], '/media/{media}', [MediaController::class, 'update']);
    Route::post('/media/{media}/thumbnail', [MediaController::class, 'updateThumbnail']);
    Route::delete('/media/{media}', [MediaController::class, 'destroy']);
});
