<?php

namespace App\Http\Controllers\Api\V1\Auditor;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StatisticsController extends Controller
{
    /**
     * Auditor uchun tashkilot statistikasini qaytarish
     */
    public function dashboard(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        
        // Fakultetlar va ularning kafedralari sonini olish
        $faculties = Faculty::where('organization_id', $orgId)
            ->withCount('departments')
            ->get();
            
        $stats = [
            'faculties_count' => $faculties->count(),
            'departments_count' => $faculties->sum('departments_count'),
            'groups_count' => Group::where('organization_id', $orgId)->count(),
            'students_count' => Group::where('organization_id', $orgId)
                ->withCount('students')
                ->get()
                ->sum('students_count'),
        ];
        
        return response()->json([
            'status' => true, 
            'data' => [
                'overview' => $stats,
                'faculties' => $faculties
            ]
        ]);
    }
}
