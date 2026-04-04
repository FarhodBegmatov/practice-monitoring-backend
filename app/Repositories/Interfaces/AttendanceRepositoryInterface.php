<?php

namespace App\Repositories\Interfaces;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Collection;

interface AttendanceRepositoryInterface
{
    /**
     * Talabaning ma'lum bir kundagi davomatini tekshirish
     */
    public function exists(int $studentId, string $date): bool;

    /**
     * Yangi davomat yozuvi yaratish
     */
    public function create(array $data): Attendance;

    /**
     * Guruhning ma'lum bir kundagi davomatlarini olish
     */
    public function getGroupAttendance(int $groupId, string $date): Collection;

    /**
     * Guruh uchun statistikani hisoblash (count)
     */
    public function getPresentCount(int $groupId, string $date): int;
}
