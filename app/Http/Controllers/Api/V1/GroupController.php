<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Group\StoreGroupRequest;
use App\Http\Requests\Api\V1\Group\UpdateGroupRequest;
use App\Http\Resources\Api\V1\Group\GroupResource;
use App\Http\Resources\Api\V1\Group\GroupCollection;
use App\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

/**
 * Class GroupController
 * Ko'p tillilik va API Resource qatlami bilan integratsiya qilingan
 */
class GroupController extends Controller
{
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
    public function index(): JsonResponse
    {
        $groups = $this->groupService->getOrganizationGroups(
            Auth::user()->organization_id
        );

        return response()->json([
            'status' => true,
            'message' => __('messages.success'),
            'data' => new GroupCollection($groups)
        ]);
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

        return response()->json([
            'status' => true,
            'message' => __('messages.success'), // "Amal muvaffaqiyatli bajarildi."
            'data' => new GroupResource($group)
        ], 201);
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

        return response()->json([
            'status' => true,
            'message' => __('messages.success'),
            'data' => new GroupResource($group)
        ]);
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

            return response()->json([
                'status' => true,
                'message' => __('messages.success')
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400);
        }
    }
}