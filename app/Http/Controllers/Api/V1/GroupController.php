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

/**
 * Class GroupController
 * Clean Code va API Resource qatlami bilan integratsiya qilingan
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
     * Tashkilotga tegishli barcha guruhlar (Collection bilan)
     */
    public function index(): JsonResponse
    {
        $groups = $this->groupService->getOrganizationGroups(
            Auth::user()->organization_id
        );

        // GroupCollection meta-ma'lumotlar bilan qaytaradi
        return response()->json([
            'status' => true,
            'data' => new GroupCollection($groups)
        ]);
    }

    /**
     * Yangi guruh yaratish (Resource bilan)
     */
    public function store(StoreGroupRequest $request): JsonResponse
    {
        $group = $this->groupService->createGroup(
            $request->validated(),
            Auth::user()->organization_id
        );

        return response()->json([
            'status' => true,
            'message' => 'Guruh muvaffaqiyatli yaratildi',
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
            'message' => 'Guruh ma’lumotlari muvaffaqiyatli yangilandi',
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
                'message' => 'Guruh bazadan o‘chirildi'
            ]);
        } catch (\Exception $e) {
            // Servisdan qaytgan xatolarni tutib olish
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400);
        }
    }
}