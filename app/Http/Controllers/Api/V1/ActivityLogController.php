<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ActivityLog\StoreActivityLogRequest;
use App\Services\ActivityLogService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\Api\V1\ActivityLog\ActivityLogResource;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    use ApiExceptionHandlerTrait;

    public function __construct(
        protected ActivityLogService $activityLogService
    ) {
    }

    /**
     * Talabaning bugungi topshiriqlarini olish
     */
    public function todayLog(Request $request): JsonResponse
    {
        $logs = \App\Models\ActivityLog::where('user_id', auth()->id())
            ->whereDate('created_at', now()->toDateString())
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => ActivityLogResource::collection($logs)->resolve()
        ]);
    }

    /**
     * Bugun hisobot topshirilganligini tekshirish
     */
    public function todayCheck(): JsonResponse
    {
        $hasLog = \App\Models\ActivityLog::where('user_id', auth()->id())
            ->whereDate('created_at', now()->toDateString())
            ->exists();

        return response()->json([
            'status' => true,
            'has_log' => $hasLog
        ]);
    }

    /**
     * Talabaning kunlik hisobotini (rasm/fayl bilan) saqlash
     */
    public function store(StoreActivityLogRequest $request): JsonResponse
    {
        $log = $this->activityLogService->storeLog(
            $request->validated(),
            auth()->id()
        );

        return $this->successResponse(new ActivityLogResource($log), __('messages.activity_success'), 201);
    }

    /**
     * Mavjud topshiriqni tahrirlash
     */
    public function update(StoreActivityLogRequest $request, $id): JsonResponse
    {
        $log = \App\Models\ActivityLog::where('user_id', auth()->id())->findOrFail($id);
        
        $updatedLog = $this->activityLogService->updateLog(
            $log,
            $request->validated()
        );

        return $this->successResponse(new ActivityLogResource($updatedLog), __('messages.activity_success'));
    }
}