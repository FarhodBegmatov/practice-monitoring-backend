<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ActivityLog\StoreActivityLogRequest;
use App\Services\ActivityLogService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\JsonResponse;

class ActivityLogController extends Controller
{
    use ApiExceptionHandlerTrait;

    public function __construct(
        protected ActivityLogService $activityLogService
    ) {
    }

    /**
     * Talabaning kunlik hisobotini (rasm bilan) saqlash
     */
    public function store(StoreActivityLogRequest $request): JsonResponse
    {
        $log = $this->activityLogService->storeLog(
            $request->validated(),
            auth()->id()
        );

        return $this->successResponse($log, __('messages.activity_success'), 201);
    }
}