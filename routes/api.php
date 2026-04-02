<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;

/*
|--------------------------------------------------------------------------
| API Routes - V1 (Practice Monitoring System)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /**
     * --- OCHIQ YO'LLAR (PUBLIC ROUTES) ---
     * Bu yo'llar uchun token talab qilinmaydi.
     */
    Route::prefix('auth')->group(function () {
        // Universitet admini ro'yxatdan o'tishi
        Route::post('register', [RegisterController::class, 'register']);

        // Barcha foydalanuvchilar (Admin, Supervisor, Student) uchun login
        Route::post('login', [LoginController::class, 'login']);
    });


    /**
     * --- HIMOYALANGAN YO'LLAR (PROTECTED ROUTES) ---
     * Faqat yaroqli Bearer Token'ga ega foydalanuvchilar uchun.
     */
    Route::middleware('auth:sanctum')->group(function () {

        // Auth amallari
        Route::prefix('auth')->group(function () {
            // Tizimdan chiqish (Tokenni o'chirish)
            Route::post('logout', [LoginController::class, 'logout']);

            // Joriy foydalanuvchi ma'lumotlarini olish
            Route::get('me', function (Request $request) {
                return response()->json([
                    'status' => 'success',
                    'data' => $request->user()->load('organization')
                ]);
            });
        });

        /**
         * --- ADMIN PANELI (ADMIN & SUPERVISOR ONLY) ---
         * Kelasi haftada bu yerga guruhlar va foydalanuvchilar boshqaruvi qo'shiladi.
         */
        Route::prefix('admin')->group(function () {
            // Masalan: Route::apiResource('groups', GroupController::class);
            // Masalan: Route::apiResource('users', UserController::class);
        });

        /**
         * --- MOBIL ILOVA (STUDENTS ONLY) ---
         * Talabalar uchun davomat va topshiriqlar API.
         */
        Route::prefix('mobile')->group(function () {
            // Masalan: Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);
        });

    });
});