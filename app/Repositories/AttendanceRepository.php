<?php

namespace App\Repositories;

use App\Models\Attendance;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class AttendanceRepository implements AttendanceRepositoryInterface
{
    public function exists(int $studentId, string $date): bool
    {
        return Attendance::where('student_id', $studentId)
            ->where('date', $date)
            ->exists();
    }

    public function create(array $data): Attendance
    {
        return Attendance::create($data);
    }

    public function getGroupAttendance(int $groupId, string $date): Collection
    {
        return Attendance::where('group_id', $groupId)
            ->where('date', $date)
            ->get();
    }

    public function getPresentCount(int $groupId, string $date): int
    {
        return Attendance::where('group_id', $groupId)
            ->where('date', $date)
            ->where('status', 'present')
            ->count();
    }
}
