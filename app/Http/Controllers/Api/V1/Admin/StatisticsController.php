<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\Group;
use App\Models\User;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class StatisticsController extends Controller
{
    /**
     * Admin (Tashkilot Admini) uchun umumiy statistika
     */
    public function overview(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $today = Carbon::today()->toDateString();
        
        $facultiesCount = Faculty::where('organization_id', $orgId)->count();
        $departmentsCount = Department::whereHas('faculty', function($q) use ($orgId) {
            $q->where('organization_id', $orgId);
        })->count();

        $groupsCount = Group::whereHas('department.faculty', function($q) use ($orgId) {
            $q->where('organization_id', $orgId);
        })->count();
        
        $studentsCount = User::where('organization_id', $orgId)
            ->where('role', 'student')
            ->count();

        $supervisorsCount = User::where('organization_id', $orgId)
            ->where('role', 'supervisor')
            ->count();
            
        $presentToday = Attendance::where('date', $today)
            ->whereHas('student', function($q) use ($orgId) {
                $q->where('organization_id', $orgId);
            })->count();
            
        $attendancePercentage = $studentsCount > 0 
            ? round(($presentToday / $studentsCount) * 100, 1) 
            : 0;
            
        return response()->json([
            'status' => true,
            'data' => [
                'totals' => [
                    'faculties' => $facultiesCount,
                    'departments' => $departmentsCount,
                    'groups' => $groupsCount,
                    'students' => $studentsCount,
                    'supervisors' => $supervisorsCount,
                ],
                'attendance' => [
                    'today_present' => $presentToday,
                    'today_percentage' => $attendancePercentage
                ]
            ]
        ]);
    }

    /**
     * Tashkilot ichidagi fakultetlar ro'yxati va statistikasi
     */
    public function faculties(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $today = Carbon::today()->toDateString();
        
        $faculties = Faculty::where('organization_id', $orgId)
            ->withCount(['departments'])
            ->get();

        foreach ($faculties as $faculty) {
            $faculty->students_count = User::where('role', 'student')
                ->whereHas('group', function($q) use ($faculty) {
                    $q->where('faculty_id', $faculty->id);
                })->count();
            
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
     * Fakultet ichidagi kafedralar ro'yxati va statistikasi
     */
    public function departments(Request $request, int $facultyId): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $today = Carbon::today()->toDateString();
        
        // Ensure faculty belongs to the admin's organization
        $faculty = Faculty::where('organization_id', $orgId)->findOrFail($facultyId);
        
        $departments = Department::where('faculty_id', $faculty->id)
            ->withCount(['groups'])
            ->get();

        foreach ($departments as $dept) {
            $dept->students_count = User::where('role', 'student')
                ->whereHas('group', function($q) use ($dept) {
                    $q->where('department_id', $dept->id);
                })->count();
            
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
     * Kafedra ichidagi guruhlar ro'yxati va statistikasi
     */
    public function groups(Request $request, int $departmentId): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $today = Carbon::today()->toDateString();
        
        // Ensure department belongs to the admin's organization (via faculty)
        $department = Department::whereHas('faculty', function($q) use ($orgId) {
            $q->where('organization_id', $orgId);
        })->findOrFail($departmentId);
        
        $groups = Group::where('department_id', $department->id)
            ->withCount(['students'])
            ->get();

        foreach ($groups as $group) {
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

    /**
     * Foydalanuvchiga (Supervisor) tegishli guruhlar ro'yxati va statistikasi
     */
    public function userGroups(Request $request, int $userId): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $today = Carbon::today()->toDateString();
        
        $user = User::where('organization_id', $orgId)->findOrFail($userId);
        
        $groups = Group::where('supervisor_id', $user->id)
            ->withCount(['students'])
            ->get();

        foreach ($groups as $group) {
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
