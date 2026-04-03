<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use App\Models\Group;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class AttendanceService
{
    /**
     * Talabani geofencing orqali davomatdan o'tkazish
     * * @param array $coords ['lat' => float, 'lng' => float]
     * @param int $studentId
     * @return Attendance
     * @throws Exception
     */
    public function checkIn(array $coords, int $studentId): Attendance
    {
        // 1. Talaba va uning guruhini yuklaymiz
        $student = User::with('group')->findOrFail($studentId);
        $group = $student->group;

        if (!$group) {
            throw new Exception("Siz hech qanday guruhga biriktirilmagansiz.", 404);
        }

        // 2. Bugun uchun allaqachon davomat qilinganligini tekshiramiz
        $today = Carbon::today()->toDateString();
        $alreadyExists = Attendance::where('student_id', $studentId)
            ->where('date', $today)
            ->exists();

        if ($alreadyExists) {
            throw new Exception("Bugun uchun allaqachon davomatdan o'tgansiz.", 400);
        }

        // 3. Masofani hisoblaymiz (metrlarda)
        $distance = $this->calculateDistance(
            $coords['lat'],
            $coords['lng'],
            $group->lat,
            $group->lng
        );

        // 4. Radius tekshiruvi (Senior Tip: Radius guruh modelida saqlangan bo'lishi kerak)
        $allowedRadius = $group->radius ?? 100; // Standart 100 metr

        if ($distance > $allowedRadius) {
            throw new Exception(
                sprintf(
                    "Siz guruh hududidan tashqaridasiz. Masofa: %d metr. Ruxsat etilgan: %d metr.",
                    round($distance),
                    $allowedRadius
                ),
                403
            );
        }

        // 5. Davomatni saqlaymiz
        return DB::transaction(function () use ($student, $group, $coords, $distance, $today) {
            return Attendance::create([
                'student_id' => $student->id,
                'group_id' => $group->id,
                'supervisor_id' => $group->supervisor_id,
                'date' => $today,
                'status' => 'present',
                'lat' => $coords['lat'],
                'lng' => $coords['lng'],
                'distance' => (int) $distance,
            ]);
        });
    }

    /**
     * Haversine formulasi: Ikki nuqta orasidagi masofani hisoblash
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Yer radiusi metrlarda

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * O'qituvchi uchun guruhning bugungi davomat statistikasini olish
     */
    public function getGroupAttendance(int $groupId, string $date)
    {
        return Attendance::with('student:id,name')
            ->where('group_id', $groupId)
            ->where('date', $date)
            ->get();
    }

    public function getGroupStatistics(int $groupId, string $date)
    {
        // 1. Guruhdagi jami talabalar soni
        $totalStudents = \App\Models\User::where('group_id', $groupId)
            ->where('role', 'student')
            ->count();

        // 2. Shu kuni kelgan talabalar soni
        $presentCount = \App\Models\Attendance::where('group_id', $groupId)
            ->where('date', $date)
            ->where('status', 'present')
            ->count();

        // 3. Foizni hisoblaymiz
        $attendancePercentage = $totalStudents > 0
            ? round(($presentCount / $totalStudents) * 100, 1)
            : 0;

        return [
            'total_students' => $totalStudents,
            'present_count' => $presentCount,
            'absent_count' => $totalStudents - $presentCount,
            'percentage' => $attendancePercentage . '%',
            'date' => $date
        ];
    }
}