<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Attendance\CheckInRequest;
use App\Http\Resources\Api\V1\Attendance\AttendanceResource;
use App\Services\AttendanceService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

/**
 * @group Davomat boshqaruvi (Attendance)
 *
 * Talabalar davomati, guruh hisobotlari va statistika bilan ishlash uchun API.
 */
class AttendanceController extends Controller
{
    use ApiExceptionHandlerTrait;

    public function __construct(
        protected AttendanceService $attendanceService
    ) {
    }

    /**
     * Talaba davomati (Check-in)
     *
     * Bu yerda endpoint haqida batafsil ma'lumot yoziladi.
     * Scribe birinchi qatorni (Talaba davomati) sarlavha deb oladi.
     * * @authenticated
     * @subgroup Talaba amallari
     * 
     * * @bodyParam lat float required Talabaning joriy kenglik koordinatasi. Example: 41.3111
     * * @bodyParam lng float required Talabaning joriy uzunlik koordinatasi. Example: 69.2797
     * * @response 201 {
     * "status": true,
     * "message": "Davomat muvaffaqiyatli qayd etildi!",
     * "data": { "id": 1, "status": "present" }
     * }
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
            return $this->errorResponse($e);
        }
    }

    /**
     * Talabaning bugungi davomatini olish
     */
    public function todayAttendance(): JsonResponse
    {
        $attendance = \App\Models\Attendance::where('student_id', Auth::id())
            ->whereDate('date', now()->toDateString())
            ->first();

        return response()->json([
            'status' => true,
            'data' => $attendance ? new AttendanceResource($attendance) : null
        ]);
    }

    /**
     * Guruh hisoboti
     * * Ma'lum bir guruhning ma'lum bir kundagi barcha talabalari davomat ro'yxatini qaytaradi.
     * * @authenticated
     * @subgroup Admin va Supervisor amallari
     * * @urlParam groupId int required Guruh ID raqami. Example: 5
     * @queryParam date string Sanani ko'rsatish (Format: Y-m-d). Default: bugungi sana. Example: 2026-04-03
     * * @response {
     * "status": true,
     * "message": "Amal muvaffaqiyatli bajarildi.",
     * "data": [
     * { "id": 1, "student_name": "Ali", "status": "present", ... },
     * { "id": 2, "student_name": "Vali", "status": "absent", ... }
     * ]
     * }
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
     * Guruh statistikasi
     * * Guruhdagi talabalarning kelgan-kelmaganligi bo'yicha umumiy raqamlar (foiz va sonlarda).
     * * @authenticated
     * @subgroup Admin va Supervisor amallari
     * * @urlParam groupId int required Guruh ID raqami. Example: 5
     * @queryParam date string Sanani ko'rsatish (Format: Y-m-d). Example: 2026-04-03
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

    /**
     * Yuz orqali davomatni belgilash (Admin Panel uchun)
     */
    public function markFaceAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'nullable|exists:users,id',
            'type' => 'required|in:arrival,departure',
            'descriptor' => 'nullable|array'
        ]);

        try {
            $studentId = $request->student_id ?? auth()->id();
            $descriptor = $request->descriptor;

            $attendance = $this->attendanceService->markFaceAttendance((int) $studentId, $request->type, $descriptor);

            return response()->json([
                'status' => true,
                'message' => __('messages.attendance_success'),
                'data' => new AttendanceResource($attendance)
            ], 201);
        } catch (Exception $e) {
            return $this->errorResponse($e);
        }
    }

    /**
     * Biometrik ma'lumotlarni ro'yxatdan o'tkazish
     */
    public function registerBiometrics(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'descriptor' => 'required|array'
        ]);

        try {
            $user = \App\Models\User::findOrFail($request->user_id);
            $user->face_descriptor = $request->descriptor;
            $user->save();

            return response()->json([
                'status' => true,
                'message' => 'Biometrika muvaffaqiyatli saqlandi'
            ]);
        } catch (Exception $e) {
            return $this->errorResponse($e);
        }
    }
}