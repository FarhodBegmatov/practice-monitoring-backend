<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Attendance\CheckInRequest;
use App\Http\Resources\Api\V1\Attendance\AttendanceResource;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

/**
 * Class AttendanceController
 * Talabalar davomati va o'qituvchi nazorati uchun API
 */
class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {
    }

    /**
     * Talaba uchun: "Men keldim" tugmasi (Auto Geofencing)
     * Ruxsat: faqat 'student' (Middleware orqali)
     */
    public function checkIn(CheckInRequest $request): JsonResponse
    {
        try {
            $attendance = $this->attendanceService->checkIn(
                $request->validated(),
                Auth::id()
            );

            return response()->json([
                'status' => true,
                'message' => __('messages.attendance_success'),
                'data' => new AttendanceResource($attendance)
            ], 201);

        } catch (Exception $e) {
            $statusCode = (int) $e->getCode();

            // Status kod 100-599 oralig'ida bo'lishini ta'minlash
            if ($statusCode < 100 || $statusCode >= 600) {
                $statusCode = 400;
            }

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], $statusCode);
        }
    }

    /**
     * O'qituvchi uchun: Guruhning ma'lum bir kundagi davomati
     * Ruxsat: 'admin', 'supervisor' (Middleware orqali)
     */
    public function groupReport(Request $request, int $groupId): JsonResponse
    {
        $date = $request->query('date', now()->toDateString());

        $attendances = $this->attendanceService->getGroupAttendance($groupId, $date);

        return response()->json([
            'status' => true,
            'message' => __('messages.success'),
            'data' => AttendanceResource::collection($attendances)
        ]);
    }

    /**
     * Statistika API
     * Ruxsat: 'admin', 'supervisor' (Middleware orqali)
     */
    public function statistics(Request $request, int $groupId): JsonResponse
    {
        $date = $request->query('date', now()->toDateString());
        $stats = $this->attendanceService->getGroupStatistics($groupId, $date);

        return response()->json([
            'status' => true,
            'message' => __('messages.success'),
            'data' => $stats
        ]);
    }
}