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
     */
    public function checkIn(array $coords, int $studentId): Attendance
    {
        // 1. Talaba va uning guruhini yuklaymiz
        $student = User::with('group')->findOrFail($studentId);
        $group = $student->group;

        if (!$group) {
            // "Siz hech qanday guruhga biriktirilmagansiz."
            throw new Exception(__('messages.no_group'), 404);
        }

        // 2. Bugun uchun allaqachon davomat qilinganligini tekshiramiz
        $today = Carbon::today()->toDateString();
        $alreadyExists = Attendance::where('student_id', $studentId)
            ->where('date', $today)
            ->exists();

        if ($alreadyExists) {
            // "Siz bugun uchun allaqachon davomatdan o‘tgansiz."
            throw new Exception(__('messages.already_checked'), 400);
        }

        // 3. Masofani hisoblaymiz (metrlarda)
        $distance = $this->calculateDistance(
            $coords['lat'],
            $coords['lng'],
            $group->lat,
            $group->lng
        );

        // 4. Radius tekshiruvi
        $allowedRadius = $group->radius ?? 100;

        if ($distance > $allowedRadius) {
            // "Siz guruh hududidan tashqaridasiz. Masofa: :distance metr."
            throw new Exception(
                __('messages.out_of_range', [
                    'distance' => round($distance),
                    'allowed' => $allowedRadius
                ]),
                403
            );
        }

        // 5. Davomatni saqlaymiz
        $attendance = DB::transaction(function () use ($student, $group, $coords, $distance, $today) {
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

        // 6. Real-time hodisani ishga tushiramiz (Broadcast)
        // Bu admin panelga xabar yuboradi
        event(new \App\Events\StudentCheckedIn($attendance));

        return $attendance;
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
     * O'qituvchi uchun statistika
     */
    public function getGroupStatistics(int $groupId, string $date)
    {
        $totalStudents = User::where('group_id', $groupId)
            ->where('role', 'student')
            ->count();

        $presentCount = Attendance::where('group_id', $groupId)
            ->where('date', $date)
            ->where('status', 'present')
            ->count();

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

    /**
     * Guruhning ma'lum bir kundagi davomatini olish (hamma talabalar bilan)
     */
    public function getGroupAttendance(int $groupId, string $date)
    {
        // 1. Guruhdagi barcha talabalarni olamiz
        $students = User::where('group_id', $groupId)
            ->where('role', 'student')
            ->get();

        // 2. Shu kundagi mavjud davomatlarni olamiz
        $attendances = Attendance::where('group_id', $groupId)
            ->where('date', $date)
            ->get()
            ->keyBy('student_id');

        // 3. Har bir talaba uchun davomat ob'ektini hosil qilamiz (agar yo'q bo'lsa 'absent')
        return $students->map(function ($student) use ($attendances, $date) {
            if ($attendances->has($student->id)) {
                return $attendances->get($student->id);
            }

            // Mavjud bo'lmasa, vaqtinchalik 'absent' modelini qaytaramiz (bazaga saqlanmaydi)
            $attendance = new Attendance([
                'student_id' => $student->id,
                'group_id' => $student->group_id,
                'date' => $date,
                'status' => 'absent',
            ]);

            // Student relationni yuklab qo'yamiz (Resource uchun kerak)
            $attendance->setRelation('student', $student);

            return $attendance;
        });
    }
}