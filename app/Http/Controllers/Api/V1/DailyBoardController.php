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
            \Illuminate\Support\Facades\Log::error("DailyBoard error: " . $e->getMessage(), [
                'groupId' => $groupId,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * CSV formatida yuklab olish uchun (server-side, Content-Disposition bilan)
     */
    public function export(Request $request, int $groupId)
    {
        // Token query param orqali keladi — qo'lda tekshiramiz
        $rawToken = $request->query('token');
        if (!$rawToken) {
            return response()->json(['status' => false, 'message' => 'Token topilmadi.'], 401);
        }

        $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($rawToken);
        if (!$accessToken || !$accessToken->tokenable) {
            return response()->json(['status' => false, 'message' => 'Token yaroqsiz yoki muddati o\'tgan.'], 401);
        }

        $user = $accessToken->tokenable;

        try {
            $type = $request->query('type', 'daily'); // 'daily', 'overall', 'summary'
            $date = $request->query('date', now()->toDateString());
            $orgId = $request->query('organization_id', $user->organization_id);

            \Illuminate\Support\Facades\Log::info("Export called", ['groupId' => $groupId, 'type' => $type, 'user' => $user->id]);

            // Superadmin bo'lsa butun tizim bo'yicha yoki tanlangan tashkilot bo'yicha export
            if ($user->role === 'superadmin' && $request->has('organization_id')) {
                $orgId = $request->query('organization_id');
            }

            // CSV tarkibini shakllantirish
            $bom = "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
            $rows = '';
            $header = '';
            $fileName = 'statistika_' . $date . '.csv';

            if ($type === 'summary') {
                // Admin/Auditor/Superadmin uchun fakul'tetlar yoki kafedralar ro'yxati (Hierarchy summary)
                $header = "Nomi,Talabalar Soni,Davomat Foizi\r\n";
                
                if ($groupId === 0) {
                    $stats = \App\Models\Faculty::where('organization_id', $orgId)
                        ->withCount('students')
                        ->withCount(['students as present_count' => function ($q) use ($date) {
                            $q->whereHas('attendances', function ($q2) use ($date) {
                                $q2->where('date', $date)->where('status', 'present');
                            });
                        }])
                        ->get();
                    $fileName = 'tashkilot_monitoringi_' . $date . '.csv';
                } else {
                    $stats = \App\Models\Department::where('faculty_id', $groupId)
                        ->withCount('students')
                        ->withCount(['students as present_count' => function ($q) use ($date) {
                            $q->whereHas('attendances', function ($q2) use ($date) {
                                $q2->where('date', $date)->where('status', 'present');
                            });
                        }])
                        ->get();
                    $fileName = 'fakultet_monitoringi_' . $date . '.csv';
                }

                foreach ($stats as $item) {
                    $pct = $item->students_count > 0 ? min(100, round(($item->present_count / $item->students_count) * 100)) : 0;
                    $rows .= implode(',', [
                        '"' . str_replace('"', '""', $item->name) . '"',
                        $item->students_count,
                        $pct . '%',
                    ]) . "\r\n";
                }
            } else {
                // Mevjud guruhli export (daily/overall)
                $data = $this->attendanceService->getDailyBoardData($groupId, $date, null);
                $overallStats = $this->attendanceService->getOverallStats($groupId, null);

                if ($type === 'overall') {
                    $dates = $overallStats['overview']['dates'] ?? [];
                    $dateHeaders = implode(',', array_map(fn($d) => date('d.m', strtotime($d)), $dates));
                    $header = "ID,Talaba,Telefon,Jami," . $dateHeaders . "\r\n";
                    
                    foreach ($overallStats['students'] ?? [] as $student) {
                        $dailyRow = [];
                        foreach ($student['daily_statuses'] ?? [] as $ds) {
                            if ($ds['status'] === 'present') {
                                $dailyRow[] = $ds['task_status'] === 'completed' ? 'K+T' : 'Keldi';
                            } else {
                                $dailyRow[] = '-';
                            }
                        }

                        $rows .= implode(',', [
                            $student['id'],
                            '"' . str_replace('"', '""', $student['name']) . '"',
                            $student['phone'] ?? '-',
                            '="' . $student['present_count'] . '/' . ($overallStats['overview']['total_required_days'] ?? '?') . '"',
                            implode(',', $dailyRow)
                        ]) . "\r\n";
                    }
                    $fileName = 'umumiy_statistika_' . $groupId . '_' . $date . '.csv';
                } else {
                    $header = "ID,Talaba,Keldi Vaqti,Ketdi Vaqti,Topshiriq,Holat\r\n";
                    foreach ($data as $student) {
                        $checkIn = $student['check_in'] ? \Carbon\Carbon::parse($student['check_in'])->format('H:i') : 'Kelmadi';
                        $checkOut = $student['check_out'] ? \Carbon\Carbon::parse($student['check_out'])->format('H:i') : '-';
                        $rows .= implode(',', [
                            $student['id'],
                            '"' . str_replace('"', '""', $student['name']) . '"',
                            $checkIn,
                            $checkOut,
                            $student['task_status'] === 'completed' ? 'Topshirilgan' : 'Kutilmoqda',
                            $student['status'] === 'present' ? 'Kelgan' : 'Kelmadi',
                        ]) . "\r\n";
                    }
                    $fileName = 'kunlik_monitoring_' . $groupId . '_' . $date . '.csv';
                }
            }

            $csvContent = $bom . $header . $rows;

            return response($csvContent, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Cache-Control'       => 'no-store, no-cache',
                'Pragma'              => 'no-cache',
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
