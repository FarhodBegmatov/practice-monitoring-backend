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
     * POST /api/v1/attendance/check-in
     */
    public function checkIn(CheckInRequest $request): JsonResponse
    {
        try {
            // Faqat talabalar davomat qila oladi
            if (Auth::user()->role !== 'student') {
                return response()->json([
                    'status' => false,
                    'message' => 'Faqat talabalar davomatdan o‘ta oladi.'
                ], 403);
            }

            $attendance = $this->attendanceService->checkIn(
                $request->validated(),
                Auth::id()
            );

            return response()->json([
                'status' => true,
                'message' => 'Davomat muvaffaqiyatli qayd etildi!',
                'data' => new AttendanceResource($attendance)
            ], 201);

        } catch (Exception $e) {
            $statusCode = (int) $e->getCode();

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
     * GET /api/v1/attendance/group/{groupId}?date=2024-05-20
     */
    public function groupReport(Request $request, int $groupId): JsonResponse
    {
        // Faqat admin yoki supervisor ko'ra oladi
        if (!in_array(Auth::user()->role, ['admin', 'supervisor'])) {
            return response()->json(['status' => false, 'message' => 'Ruxsat etilmadi.'], 403);
        }

        $date = $request->query('date', now()->toDateString());

        $attendances = $this->attendanceService->getGroupAttendance($groupId, $date);

        return response()->json([
            'status' => true,
            'data' => AttendanceResource::collection($attendances)
        ]);
    }

    public function statistics(Request $request, int $groupId): JsonResponse
    {
        // Faqat admin va supervisorlar ko'ra oladi
        if (!in_array(Auth::user()->role, ['admin', 'supervisor'])) {
            return response()->json(['message' => 'Ruxsat berilmagan'], 403);
        }

        $date = $request->query('date', now()->toDateString());
        $stats = $this->attendanceService->getGroupStatistics($groupId, $date);

        return response()->json([
            'status' => true,
            'data' => $stats
        ]);
    }
}