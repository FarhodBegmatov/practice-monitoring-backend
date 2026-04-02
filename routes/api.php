<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\GroupController; // Yangi controller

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
         * Guruhlar va foydalanuvchilar boshqaruvi.
         */
        Route::prefix('admin')->group(function () {

            // Guruhlar yo'nalishlari
            Route::get('groups', [GroupController::class, 'index']);      // Guruhlar ro'yxati
            Route::post('groups', [GroupController::class, 'store']);    // Yangi guruh qo'shish
            Route::put('groups/{id}', [GroupController::class, 'update']); // Guruhni tahrirlash
            Route::delete('groups/{id}', [GroupController::class, 'destroy']); // Guruhni o'chirish

            // Kelgusida: 
            // Route::apiResource('users', UserController::class);
        });

        /**
         * --- MOBIL ILOVA (STUDENTS ONLY) ---
         * Talabalar uchun davomat va topshiriqlar API.
         */
        Route::prefix('mobile')->group(function () {
            // Kelgusida: 
            // Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);
        });

    });
});