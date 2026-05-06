<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Group\StoreGroupRequest;
use App\Http\Requests\Api\V1\Group\UpdateGroupRequest;
use App\Http\Resources\Api\V1\Group\GroupResource;
use App\Http\Resources\Api\V1\Group\GroupCollection;
use App\Services\GroupService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

/**
 * Class GroupController
 * Ko'p tillilik va API Resource qatlami bilan integratsiya qilingan
 */
class GroupController extends Controller
{
    use ApiExceptionHandlerTrait;

    /**
     * Konstruktor orqali servisni inject qilamiz
     */
    public function __construct(
        protected GroupService $groupService
    ) {
    }

    /**
     * Tashkilotga tegishli barcha guruhlar
     */
    public function index(\Illuminate\Http\Request $request): JsonResponse
    {
        $user = Auth::user();
        $supervisorId = $user->role === 'supervisor' ? $user->id : $request->query('supervisor_id');
        
        // Ensure supervisorId is an integer if provided
        $supervisorId = $supervisorId ? (int)$supervisorId : null;

        $groups = $this->groupService->getOrganizationGroups(
            $user->organization_id,
            $supervisorId
        );

        return $this->successResponse(new GroupCollection($groups));
    }

    /**
     * Yangi guruh yaratish
     */
    public function store(StoreGroupRequest $request): JsonResponse
    {
        $group = $this->groupService->createGroup(
            $request->validated(),
            Auth::user()->organization_id
        );

        return $this->successResponse(new GroupResource($group), __('messages.success'), 201);
    }

    /**
     * Guruh ma'lumotlarini yangilash
     */
    public function update(UpdateGroupRequest $request, int $id): JsonResponse
    {
        $group = $this->groupService->updateGroup(
            $id,
            $request->validated(),
            Auth::user()->organization_id
        );

        return $this->successResponse(new GroupResource($group));
    }

    /**
     * Guruhni o'chirish
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->groupService->deleteGroup(
                $id,
                Auth::user()->organization_id
            );

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse($e);
        }
    }
}