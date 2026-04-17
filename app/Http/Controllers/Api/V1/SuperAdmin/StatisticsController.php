<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\Group;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class StatisticsController extends Controller
{
    /**
     * Umumiy monitoring: Barcha tashkilotlar statistikasi
     */
    public function overview(): JsonResponse
    {
        $today = Carbon::today()->toDateString();
        $organizations = Organization::withCount([
            'users as students_count' => function ($query) {
                $query->where('role', 'student');
            },
            'groups as groups_count'
        ])->get();

        foreach ($organizations as $org) {
            $org->present_today = Attendance::where('date', $today)
                ->whereHas('student', function($q) use ($org) {
                    $q->where('organization_id', $org->id);
                })->count();
            
            $org->attendance_percentage = $org->students_count > 0 
                ? round(($org->present_today / $org->students_count) * 100, 1) 
                : 0;
        }

        return response()->json([
            'status' => true,
            'data' => $organizations
        ]);
    }

    /**
     * Tashkilot ichidagi fakultetlar statistikasi
     */
    public function organizationFaculties(int $id): JsonResponse
    {
        $today = Carbon::today()->toDateString();
        $faculties = Faculty::where('organization_id', $id)
            ->withCount(['departments'])
            ->get();

        foreach ($faculties as $faculty) {
            // Talabalar soni (shu fakultetdagi guruhlar orqali)
            $faculty->students_count = User::where('role', 'student')
                ->whereHas('group', function($q) use ($faculty) {
                    $q->where('faculty_id', $faculty->id);
                })->count();
            
            // Bugungi davomat
            $faculty->present_today = Attendance::where('date', $today)
                ->whereHas('group', function($q) use ($faculty) {
                    $q->where('faculty_id', $faculty->id);
                })->count();
            
            $faculty->attendance_percentage = $faculty->students_count > 0 
                ? round(($faculty->present_today / $faculty->students_count) * 100, 1) 
                : 0;
        }

        return response()->json([
            'status' => true,
            'data' => $faculties
        ]);
    }

    /**
     * Fakultet ichidagi kafedralar statistikasi
     */
    public function facultyDepartments(int $id): JsonResponse
    {
        $today = Carbon::today()->toDateString();
        $departments = Department::where('faculty_id', $id)
            ->withCount(['groups'])
            ->get();

        foreach ($departments as $dept) {
            // Talabalar soni (shu kafedradagi guruhlar orqali)
            $dept->students_count = User::where('role', 'student')
                ->whereHas('group', function($q) use ($dept) {
                    $q->where('department_id', $dept->id);
                })->count();
            
            // Bugungi davomat
            $dept->present_today = Attendance::where('date', $today)
                ->whereHas('group', function($q) use ($dept) {
                    $q->where('department_id', $dept->id);
                })->count();
            
            $dept->attendance_percentage = $dept->students_count > 0 
                ? round(($dept->present_today / $dept->students_count) * 100, 1) 
                : 0;
        }

        return response()->json([
            'status' => true,
            'data' => $departments
        ]);
    }

    /**
     * Kafedra ichidagi guruhlar statistikasi
     */
    public function departmentGroups(int $id): JsonResponse
    {
        $today = Carbon::today()->toDateString();
        $groups = Group::where('department_id', $id)
            ->withCount(['students'])
            ->get();

        foreach ($groups as $group) {
            // Bugungi davomat
            $group->present_today = Attendance::where('date', $today)
                ->where('group_id', $group->id)
                ->count();
            
            $group->attendance_percentage = $group->students_count > 0 
                ? round(($group->present_today / $group->students_count) * 100, 1) 
                : 0;
        }

        return response()->json([
            'status' => true,
            'data' => $groups
        ]);
    }
}
