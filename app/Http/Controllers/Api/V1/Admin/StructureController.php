<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StructureController extends Controller
{
    /**
     * Tashkilot fakultetlarini olish
     */
    public function getFaculties(Request $request): JsonResponse
    {
        $faculties = Faculty::where('organization_id', $request->user()->organization_id)
            ->with(['departments'])
            ->get();
        return response()->json([
            'status' => true, 
            'data' => $faculties
        ]);
    }

    /**
     * Yangi fakultet qo'shish
     */
    public function storeFaculty(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $faculty = Faculty::create([
            'organization_id' => $request->user()->organization_id,
            'name' => $validated['name']
        ]);

        return response()->json([
            'status' => true, 
            'data' => $faculty
        ], 201);
    }

    /**
     * Fakultetga yangi kafedra (bo'lim) qo'shish
     */
    public function storeDepartment(Request $request, int $facultyId): JsonResponse
    {
        $faculty = Faculty::where('organization_id', $request->user()->organization_id)
            ->findOrFail($facultyId);
            
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $department = Department::create([
            'faculty_id' => $faculty->id,
            'name' => $validated['name']
        ]);

        return response()->json([
            'status' => true, 
            'data' => $department
        ], 201);
    }

    /**
     * Fakultet ma'lumotlarini yangilash
     */
    public function updateFaculty(Request $request, int $id): JsonResponse
    {
        $faculty = Faculty::where('organization_id', $request->user()->organization_id)->findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $faculty->update(['name' => $validated['name']]);

        return response()->json(['status' => true, 'data' => $faculty]);
    }

    /**
     * Fakultetni o'chirish
     */
    public function destroyFaculty(Request $request, int $id): JsonResponse
    {
        $faculty = Faculty::where('organization_id', $request->user()->organization_id)->findOrFail($id);
        
        if ($faculty->departments()->exists()) {
            return response()->json(['status' => false, 'message' => 'Kafedralari mavjud fakultetni o\'chirib bo\'lmaydi.'], 400);
        }

        $faculty->delete();
        return response()->json(['status' => true, 'message' => 'Fakultet o\'chirildi.']);
    }

    /**
     * Kafedra ma'lumotlarini yangilash
     */
    public function updateDepartment(Request $request, int $id): JsonResponse
    {
        $department = Department::whereHas('faculty', function($q) use ($request) {
            $q->where('organization_id', $request->user()->organization_id);
        })->findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $department->update(['name' => $validated['name']]);

        return response()->json(['status' => true, 'data' => $department]);
    }

    /**
     * Kafedrani o'chirish
     */
    public function destroyDepartment(Request $request, int $id): JsonResponse
    {
        $department = Department::whereHas('faculty', function($q) use ($request) {
            $q->where('organization_id', $request->user()->organization_id);
        })->findOrFail($id);
        
        if ($department->groups()->exists()) {
            return response()->json(['status' => false, 'message' => 'Guruhlari mavjud kafedrani o\'chirib bo\'lmaydi.'], 400);
        }

        $department->delete();
        return response()->json(['status' => true, 'message' => 'Kafedra o\'chirildi.']);
    }
}
