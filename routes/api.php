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

        // Auth amallari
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
         */
        Route::prefix('admin')->group(function () {
            // Guruhlar va Foydalanuvchilar (CRUD)
            Route::apiResource('groups', GroupController::class);
            Route::apiResource('users', UserController::class);

            // Davomat hisobotlari
            Route::prefix('attendance')->group(function () {
                // Guruh hisoboti: GET /api/v1/admin/attendance/group/1
                Route::get('group/{groupId}', [AttendanceController::class, 'groupReport']);
                Route::get('group/{groupId}/stats', [AttendanceController::class, 'statistics']);
            });
        });

        /**
         * --- MOBIL ILOVA (STUDENTS ONLY) ---
         */
        Route::prefix('mobile')->group(function () {
            // Talaba davomati: POST /api/v1/mobile/attendance/check-in
            // Agar controllerda metod nomi 'store' bo'lsa, 'checkIn'ni 'store'ga almashtiring
            Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);

            Route::post('activity-log', [ActivityLogController::class, 'store']);

            // Kelgusida talaba o'z tarixini ko'rishi uchun
            // Route::get('attendance/my-history', [AttendanceController::class, 'myHistory']);
        });

    });
});