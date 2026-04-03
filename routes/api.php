<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\ActivityLogController;

/*
|--------------------------------------------------------------------------
| API Routes - V1 (Practice Monitoring System)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /**
     * --- OCHIQ YO'LLAR (PUBLIC ROUTES) ---
     */
    Route::prefix('auth')->group(function () {
        Route::post('register', [RegisterController::class, 'register']);
        Route::post('login', [LoginController::class, 'login']);
    });

    /**
     * --- HIMOYALANGAN YO'LLAR (PROTECTED ROUTES) ---
     */
    Route::middleware('auth:sanctum')->group(function () {

        // Auth amallari (Profil va Logout)
        Route::prefix('auth')->group(function () {
            Route::post('logout', [LoginController::class, 'logout']);
            Route::get('me', function (Request $request) {
                return response()->json([
                    'status' => 'success',
                    'data' => $request->user()->load(['organization', 'group'])
                ]);
            });
        });

        /**
         * --- ADMIN PANELI (ADMIN & SUPERVISOR ONLY) ---
         * Bu yerda 'role:admin,supervisor' middleware ishlatildi
         */
        Route::prefix('admin')->middleware('check.role:admin,supervisor')->group(function () {
            // Guruhlar va Foydalanuvchilar (CRUD)
            Route::apiResource('groups', GroupController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::apiResource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

            // Davomat hisobotlari
            Route::prefix('attendance')->group(function () {
                Route::get('group/{groupId}', [AttendanceController::class, 'groupReport']);
                Route::get('group/{groupId}/stats', [AttendanceController::class, 'statistics']);
            });
        });

        /**
         * --- MOBIL ILOVA (STUDENTS ONLY) ---
         * Bu yerda 'role:student' middleware ishlatildi
         */
        Route::prefix('mobile')->middleware('check.role:student')->group(function () {
            // Talaba davomati
            Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);

            // Faoliyat loglari
            Route::post('activity-log', [ActivityLogController::class, 'store']);
        });

    });
});