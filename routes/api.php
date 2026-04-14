<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\DailyBoardController;
use App\Http\Controllers\Api\V1\ActivityLogController;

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
            
            // Faqat admin va supervisor uchun ruxsat berilgan boshqa davomat amallari
            Route::prefix('attendance')->group(function () {
                Route::get('group/{groupId}', [AttendanceController::class, 'groupReport']);
                Route::get('statistics/{groupId}', [AttendanceController::class, 'statistics']);
            });
            Route::get('attendance/daily/{groupId}', [DailyBoardController::class, 'index']);
        });

        // Barcha rollar (admin, supervisor, student) uchun ruxsat berilgan davomat va monitoring amallari
        Route::prefix('attendance')->group(function () {
            Route::post('face', [AttendanceController::class, 'markFaceAttendance'])
                ->middleware('check.role:admin,supervisor,student');
            
            Route::get('daily/{groupId}', [DailyBoardController::class, 'index'])
                ->middleware('check.role:admin,supervisor,student');

            Route::get('today', [AttendanceController::class, 'todayAttendance'])
                ->middleware('check.role:student');

            Route::get('today-log', [ActivityLogController::class, 'todayLog'])
                ->middleware('check.role:student');
            
            Route::post('logs', [ActivityLogController::class, 'store'])
                ->middleware('check.role:student');

            Route::post('logs/{id}', [ActivityLogController::class, 'update'])
                ->middleware('check.role:student');
        });

        // Auth Actions
        Route::get('auth/me', function (Request $request) {
            return response()->json([
                'status' => 'success',
                'data' => $request->user()->load(['organization', 'group'])
            ]);
        });
        
        Route::prefix('profile')->group(function () {
            Route::put('/', [\App\Http\Controllers\Api\V1\Auth\ProfileController::class, 'update']);
            Route::post('/image', [\App\Http\Controllers\Api\V1\Auth\ProfileController::class, 'updateImage']);
            Route::put('/password', [\App\Http\Controllers\Api\V1\Auth\ProfileController::class, 'updatePassword']);
            Route::get('/statistics', [\App\Http\Controllers\Api\V1\Auth\ProfileController::class, 'statistics']);
        });

        Route::post('auth/logout', [LoginController::class, 'logout']);
    });
});