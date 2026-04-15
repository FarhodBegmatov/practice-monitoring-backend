<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use App\Models\Group;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use Exception;

class AttendanceService
{
    public function __construct(
        protected AttendanceRepositoryInterface $attendanceRepository
    ) {
    }

    /**
     * Talabani geofencing orqali davomatdan o'tkazish
     */
    public function checkIn(array $coords, int $studentId): Attendance
    {
        // 1. Talaba va uning guruhini yuklaymiz
        $student = User::with('group')->findOrFail($studentId);
        $group = $student->group;

        if (!$group) {
            throw new Exception(__('messages.no_group'), 404);
        }

        // 2. Bugun uchun allaqachon davomat qilinganligini tekshiramiz
        $today = Carbon::today()->toDateString();

        if ($this->attendanceRepository->exists($studentId, $today)) {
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
            return $this->attendanceRepository->create([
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

        $presentCount = $this->attendanceRepository->getPresentCount($groupId, $date);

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
        $attendances = $this->attendanceRepository->getGroupAttendance($groupId, $date)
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

    /**
     * Yuz orqali davomatni belgilash
     */
    public function markFaceAttendance(int $studentId, string $type): Attendance
    {
        $student = User::with('group')->findOrFail($studentId);
        $group = $student->group;
        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        // Bugun uchun davomat bor-yo'qligini tekshiramiz
        $attendance = Attendance::where('student_id', $studentId)
            ->where('date', $today)
            ->first();

        return DB::transaction(function () use ($student, $group, $today, $now, $type, $attendance) {
            if ($type === 'arrival') {
                if ($attendance && $attendance->check_in) {
                    throw new Exception(__('messages.already_checked'), 400);
                }

                if (!$attendance) {
                    return $this->attendanceRepository->create([
                        'student_id' => $student->id,
                        'group_id' => $group?->id,
                        'supervisor_id' => $group?->supervisor_id,
                        'date' => $today,
                        'status' => 'present',
                        'check_in' => $now->toTimeString(),
                        'lat' => $group?->lat,
                        'lng' => $group?->lng,
                        'distance' => 0,
                    ]);
                } else {
                    $attendance->update([
                        'check_in' => $now->toTimeString(),
                        'status' => 'present'
                    ]);
                    return $attendance->fresh();
                }
            } else { // departure
                if (!$attendance) {
                    // Kelganligi qayd etilmagan bo'lsa ham ketdi qilishga ruxsat beramiz (ixtiyoriy)
                    return $this->attendanceRepository->create([
                        'student_id' => $student->id,
                        'group_id' => $group?->id,
                        'supervisor_id' => $group?->supervisor_id,
                        'date' => $today,
                        'status' => 'present',
                        'check_out' => $now->toTimeString(),
                        'lat' => $group?->lat,
                        'lng' => $group?->lng,
                        'distance' => 0,
                    ]);
                } else {
                    if ($attendance->check_out) {
                        throw new Exception("Bugun uchun chiqish allaqachon qayd etilgan.", 400);
                    }

                    $attendance->update([
                        'check_out' => $now->toTimeString()
                    ]);
                    return $attendance->fresh();
                }
            }
        });
    }

    /**
     * Kunlik monitoring jadvali uchun ma'lumotlarni yig'ish
     */
    public function getDailyBoardData(int $groupId, string $date, ?int $studentId = null)
    {
        // 1. Guruhdagi barcha talabalarni yuklaymiz (davomat va topshiriqlar bilan)
        $query = User::where('group_id', $groupId)
            ->where('role', 'student');

        if ($studentId) {
            $query->where('id', $studentId);
        }

        $students = $query->with(['attendances' => function ($q) use ($date) {
                $q->where('date', $date);
            }, 'activityLogs' => function ($q) use ($date) {
                $q->whereDate('created_at', $date);
            }])
            ->get();

        // 2. Ma'lumotlarni soddalashtirilgan formatga o'tkazamiz
        return $students->map(function ($student) {
            $attendance = $student->attendances->first();
            $hasTask = $student->activityLogs->count() > 0;

            return [
                'id' => $student->id,
                'name' => $student->name,
                'check_in' => $attendance?->check_in,
                'check_out' => $attendance?->check_out,
                'status' => $attendance?->status ?? 'absent',
                'task_status' => $hasTask ? 'completed' : 'pending',
                'activity_logs' => $student->activityLogs->map(function($log) {
                    return [
                        'description' => $log->description,
                        'file_url' => $log->image_path ? \Illuminate\Support\Facades\Storage::url($log->image_path) : null,
                        'created_at' => $log->created_at->format('H:i'),
                    ];
                }),
            ];
        });
    }

    /**
     * Guruh bo'yicha yoki ma'lum bir guruhdagi talaba bo'yicha umumiy statistika (Jadval uchun)
     */
    public function getOverallStats(int $groupId, ?int $studentId = null)
    {
        $group = \App\Models\Group::find($groupId);
        $totalDays = $group ? $group->total_days : 30; // Amaliyot muddati

        // Amaliyotning nechanchi kuni (shu guruh bo'yicha davomat qayd etilgan noyob kunlar)
        $daysPassed = Attendance::where('group_id', $groupId)->distinct('date')->count('date');

        // Barcha talabalarni va ularning statistikasini yuklaymiz
        $query = \App\Models\User::where('group_id', $groupId)->where('role', 'student');
        if ($studentId) {
            $query->where('id', $studentId);
        }

        $students = $query->withCount([
            'attendances as present_count' => function ($q) {
                $q->where('status', 'present');
            },
            'attendances as absent_count' => function ($q) {
                $q->where('status', 'absent');
            },
            'activityLogs as task_count'
        ])->get();

        return [
            'overview' => [
                'total_required_days' => $totalDays,
                'days_passed' => $daysPassed,
                'total_group_presents' => (int) $students->sum('present_count'),
                'total_group_tasks' => (int) $students->sum('task_count')
            ],
            'students' => $students->map(function($student) {
                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'present_count' => $student->present_count,
                    'absent_count' => $student->absent_count,
                    'task_count' => $student->task_count,
                ];
            })
        ];
    }

    /**
     * Face ID orqali davomatni belgilash (broadcasting bilan)
     */
    public function markFaceAttendanceWithEvent(int $studentId, string $type): Attendance
    {
        $attendance = $this->markFaceAttendance($studentId, $type);
        
        // Real-time hodisani ishga tushiramiz
        event(new \App\Events\StudentCheckedIn($attendance));

        return $attendance;
    }
}
