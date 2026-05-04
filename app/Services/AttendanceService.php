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
    protected const FACE_THRESHOLD = 0.6; // Euclidean distance threshold

    public function __construct(
        protected AttendanceRepositoryInterface $attendanceRepository
    ) {
    }

    /**
     * Ikki yuz descriptorini solishtirish (Euclidean distance)
     */
    public function compareFaceDescriptors(array $descriptor1, array $descriptor2): bool
    {
        if (count($descriptor1) !== count($descriptor2)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < count($descriptor1); $i++) {
            $sum += pow($descriptor1[$i] - $descriptor2[$i], 2);
        }

        $distance = sqrt($sum);
        
        return $distance <= self::FACE_THRESHOLD;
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
    public function markFaceAttendance(int $studentId, string $type, ?array $capturedDescriptor = null): Attendance
    {
        $student = User::with('group')->findOrFail($studentId);

        // Haqiqiy yuzni aniqlash (MANDATORY)
        if (!$capturedDescriptor) {
            throw new Exception("Biometrik yuz ma'lumotlari topilmadi. Iltimos, yuzingizni kameraga to'g'ri tuting.", 422);
        }

        $storedDescriptor = $student->face_descriptor ? json_decode($student->face_descriptor, true) : null;
        
        if (!$storedDescriptor) {
            throw new Exception("Sizning yuzingiz hali admin tomonidan ro'yxatdan o'tkazilmagan.", 403);
        }

        if (!$this->compareFaceDescriptors($capturedDescriptor, $storedDescriptor)) {
            throw new Exception("Yuz mos kelmadi. Iltimos qaytadan urinib ko'ring.", 422);
        }

        $group = $student->group;
        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        // Bugun uchun davomat bor-yo'qligini tekshiramiz
        $attendance = Attendance::where('student_id', $studentId)
            ->whereDate('date', $today)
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
                $q->whereDate('date', $date);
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
                'phone' => $student->phone,
                'check_in' => $attendance && $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : null,
                'check_out' => $attendance && $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('H:i') : null,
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
        $totalDays = $group?->total_days ?? 30;
        $startDate = ($group && $group->start_date) ? Carbon::parse($group->start_date) : null;
        
        // Agar guruhda start_date bo'lmasa, birinchi davomat sanasini olamiz
        if (!$startDate) {
            $firstAttendance = Attendance::where('group_id', $groupId)->orderBy('date', 'asc')->first();
            $startDate = $firstAttendance ? Carbon::parse($firstAttendance->date) : Carbon::today()->subDays(6); // default oxirgi 7 kun
        }

        $endDate = Carbon::today();
        $dates = [];
        $currentDate = clone $startDate;
        
        // Cheksiz siklni oldini olish uchun va juda uzun bo'lib ketmasligi uchun
        $limit = 180; // max 6 oy
        while ($currentDate <= $endDate && $limit > 0) {
            $dates[] = $currentDate->toDateString();
            $currentDate->addDay();
            $limit--;
        }

        // Barcha talabalarni yuklaymiz
        $query = \App\Models\User::where('group_id', $groupId)->where('role', 'student');
        if ($studentId) {
            $query->where('id', $studentId);
        }

        $students = $query->with(['attendances', 'activityLogs'])->get();

        return [
            'overview' => [
                'total_required_days' => $totalDays,
                'days_passed' => count($dates),
                'start_date' => $startDate->toDateString(),
                'dates' => $dates,
                'total_group_presents' => Attendance::where('group_id', $groupId)->where('status', 'present')->count(),
                'total_group_tasks' => \App\Models\ActivityLog::whereHas('user', function($q) use ($groupId) {
                    $q->where('group_id', $groupId);
                })->count(),
            ],
            'students' => $students->map(function($student) use ($dates) {
                $dailyStatuses = [];
                // Davomatlarni va loglarni sana boyicha map qilib olamiz (tezroq ishlashi uchun)
                $attendanceMap = $student->attendances->keyBy('date');
                $logDates = $student->activityLogs->map(fn($log) => Carbon::parse($log->created_at)->toDateString())->unique()->values()->toArray();

                foreach ($dates as $date) {
                    $attendance = $attendanceMap->get($date);
                    $hasTask = in_array($date, $logDates);

                    $status = 'absent';
                    if ($attendance && $attendance->status === 'present') {
                        $status = 'present';
                    }

                    $dailyStatuses[] = [
                        'date' => $date,
                        'status' => $status,
                        'task_status' => $hasTask ? 'completed' : 'pending'
                    ];
                }

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'phone' => $student->phone,
                    'avatar_url' => $student->avatar_url,
                    'present_count' => $student->attendances->where('status', 'present')->count(),
                    'absent_count' => $student->attendances->where('status', 'absent')->count(),
                    'task_count' => $student->activityLogs->count(),
                    'daily_statuses' => $dailyStatuses
                ];
            })
        ];
    }

    /**
     * Face ID orqali davomatni belgilash (broadcasting bilan)
     */
    public function markFaceAttendanceWithEvent(int $studentId, string $type, ?array $descriptor = null): Attendance
    {
        $attendance = $this->markFaceAttendance($studentId, $type, $descriptor);
        
        // Real-time hodisani ishga tushiramiz
        event(new \App\Events\StudentCheckedIn($attendance));

        return $attendance;
    }
}
