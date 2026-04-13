<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\UserController;

Route::prefix('v1')->group(function () {

    // Public Routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [RegisterController::class, 'register']);
        Route::post('login', [LoginController::class, 'login']);
    });

    // Protected Routes
    Route::middleware(['auth:sanctum'])->group(function () {

        // Admin & Supervisor Panel
        Route::group([
            'prefix' => 'admin',
            'middleware' => ['check.role:admin,supervisor']
        ], function () {
            Route::apiResource('groups', GroupController::class);
            Route::apiResource('users', UserController::class);
        });

        // Auth Actions
        Route::get('auth/me', function (Request $request) {
            return response()->json([
                'status' => 'success',
                'data' => $request->user()->load(['organization', 'group'])
            ]);
        });
        Route::post('auth/logout', [LoginController::class, 'logout']);
    });
});