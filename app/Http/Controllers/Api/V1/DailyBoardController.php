<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;

class DailyBoardController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {
    }

    /**
     * Kunlik monitoring jadvali uchun ma'lumotlarni qaytaradi
     */
    public function index(Request $request, int $groupId): JsonResponse
    {
        try {
            $user = $request->user();
            $date = $request->query('date', now()->toDateString());
            
            // Talaba bo'lsa ham butun guruh monitorini ko'rishi kerak (mijoz talabi)
            $studentId = null;
            
            $data = $this->attendanceService->getDailyBoardData($groupId, $date, $studentId);
            $overallStats = $this->attendanceService->getOverallStats($groupId, $studentId);

            return response()->json([
                'status' => true,
                'message' => __('messages.success'),
                'data' => [
                    'daily_records' => $data,
                    'overall_stats' => $overallStats
                ]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
