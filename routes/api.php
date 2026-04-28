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
use App\Http\Controllers\Api\V1\SuperAdmin\OrganizationController;
use App\Http\Controllers\Api\V1\Admin\StructureController;
use App\Http\Controllers\Api\V1\Auditor\StatisticsController;
use App\Http\Controllers\Api\V1\SuperAdmin\StatisticsController as SuperAdminStats;
use App\Http\Controllers\Api\V1\NotificationController;

Route::prefix('v1')->group(function () {

    // Public Routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [RegisterController::class, 'register']);
        Route::post('login', [LoginController::class, 'login']);
    });

    // CSV export: auth guruhidan tashqarida — token controllerde tekshiriladi
    Route::get('attendance/daily/{groupId}/export', [DailyBoardController::class, 'export']);

    // Protected Routes
    Route::middleware(['auth:sanctum'])->group(function () {

        // 1. SuperAdmin: Tashkilotlarni boshqarish
        Route::group([
            'prefix' => 'super-admin',
            'middleware' => ['check.role:superadmin']
        ], function () {
            Route::apiResource('organizations', OrganizationController::class)->only(['index', 'store', 'update', 'destroy']);
            
            // Statistika va Monitoring
            Route::prefix('statistics')->group(function () {
                Route::get('overview', [SuperAdminStats::class, 'overview']);
                Route::get('organizations/{id}/faculties', [SuperAdminStats::class, 'organizationFaculties']);
                Route::get('faculties/{id}/departments', [SuperAdminStats::class, 'facultyDepartments']);
                Route::get('departments/{id}/groups', [SuperAdminStats::class, 'departmentGroups']);
            });
        });

        // 2. Admin (Tashkilot Admini): O'z tashkiloti tarkibini boshqarish
        Route::group([
            'prefix' => 'org-admin',
            'middleware' => ['check.role:admin']
        ], function () {
            Route::get('structure/faculties', [StructureController::class, 'getFaculties']);
            Route::post('structure/faculties', [StructureController::class, 'storeFaculty']);
            Route::put('structure/faculties/{id}', [StructureController::class, 'updateFaculty']);
            Route::delete('structure/faculties/{id}', [StructureController::class, 'destroyFaculty']);
            Route::post('structure/faculties/{id}/departments', [StructureController::class, 'storeDepartment']);
            Route::put('structure/departments/{id}', [StructureController::class, 'updateDepartment']);
            Route::delete('structure/departments/{id}', [StructureController::class, 'destroyDepartment']);
            Route::apiResource('users', UserController::class)->except(['index']); // Yaratish/o'chirish faqat admin uchun
        });

        // 3. Admin va Auditor uchun umumiy o'qish (Read-only) marshrutlari
        Route::group([
            'prefix' => 'org-admin',
            'middleware' => ['check.role:admin,auditor']
        ], function () {
            Route::get('users', [UserController::class, 'index']); // Auditor ham xodimlar ro'yxatini ko'rishi kerak
            Route::get('statistics/overview', [\App\Http\Controllers\Api\V1\Admin\StatisticsController::class, 'overview']);
            Route::get('statistics/faculties', [\App\Http\Controllers\Api\V1\Admin\StatisticsController::class, 'faculties']);
            Route::get('statistics/faculties/{id}/departments', [\App\Http\Controllers\Api\V1\Admin\StatisticsController::class, 'departments']);
            Route::get('statistics/departments/{id}/groups', [\App\Http\Controllers\Api\V1\Admin\StatisticsController::class, 'groups']);
            Route::get('statistics/users/{id}/groups', [\App\Http\Controllers\Api\V1\Admin\StatisticsController::class, 'userGroups']);
        });

        // 3. Auditor: Monitoring va Statistika
        Route::group([
            'prefix' => 'auditor',
            'middleware' => ['check.role:auditor']
        ], function () {
            Route::get('dashboard', [StatisticsController::class, 'dashboard']);
        });

        // 4. Admin & Supervisor Panel (Existing)
        Route::group([
            'prefix' => 'admin',
            'middleware' => ['check.role:admin,supervisor,auditor']
        ], function () {
            Route::get('groups', [GroupController::class, 'index']);
            Route::get('users', [UserController::class, 'index']);
        });

        Route::group([
            'prefix' => 'admin',
            'middleware' => ['check.role:admin,supervisor']
        ], function () {
            Route::apiResource('groups', GroupController::class)->except(['index']);
            Route::apiResource('users', UserController::class)->except(['index']);
            Route::get('structure/faculties', [StructureController::class, 'getFaculties']);
            
            // Faqat admin va supervisor uchun ruxsat berilgan boshqa davomat amallari
            Route::prefix('attendance')->group(function () {
                Route::get('group/{groupId}', [AttendanceController::class, 'groupReport']);
                Route::get('statistics/{groupId}', [AttendanceController::class, 'statistics']);
            });
            Route::get('attendance/daily/{groupId}', [DailyBoardController::class, 'index']);
            Route::post('biometrics/register', [AttendanceController::class, 'registerBiometrics']);
        });

        // Barcha rollar (admin, supervisor, student) uchun ruxsat berilgan davomat va monitoring amallari
        Route::prefix('attendance')->group(function () {
            Route::post('face', [AttendanceController::class, 'markFaceAttendance'])
                ->middleware('check.role:admin,supervisor,student');
            
            Route::get('daily/{groupId}', [DailyBoardController::class, 'index'])
                ->middleware('check.role:admin,supervisor,student,auditor');

            Route::get('today', [AttendanceController::class, 'todayAttendance'])
                ->middleware('check.role:student');

            Route::get('today-log', [ActivityLogController::class, 'todayLog'])
                ->middleware('check.role:student');
            
            Route::post('logs', [ActivityLogController::class, 'store'])
                ->middleware('check.role:student');

            Route::post('logs/{id}', [ActivityLogController::class, 'update'])
                ->middleware('check.role:student');
        });

        // Student specific actions
        Route::prefix('student')->group(function () {
            Route::get('activity-logs/today-check', [ActivityLogController::class, 'todayCheck']);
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
            Route::post('/push-token', [NotificationController::class, 'updateToken']);
        });

        Route::prefix('notifications')->group(function () {
            Route::get('/list', [NotificationController::class, 'index']);
            Route::post('/read-all', [NotificationController::class, 'markAsRead']);
        });

        Route::post('auth/logout', [LoginController::class, 'logout']);
    });
});