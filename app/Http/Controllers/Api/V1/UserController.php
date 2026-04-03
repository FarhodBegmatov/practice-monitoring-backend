<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Http\Resources\Api\V1\User\UserCollection;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {
    }

    /**
     * Tashkilot foydalanuvchilari ro'yxati
     */
    public function index(Request $request): JsonResponse
    {
        $users = $this->userService->getOrganizationUsers(
            Auth::user()->organization_id,
            $request->query('role')
        );

        return response()->json([
            'status' => true,
            'message' => __('messages.success'),
            'data' => new UserCollection($users)
        ]);
    }

    /**
     * Yangi foydalanuvchi qo'shish
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            $request->validated(),
            Auth::user()->organization_id
        );

        return response()->json([
            'status' => true,
            'message' => __('messages.success'), // "Amal muvaffaqiyatli bajarildi."
            'data' => new UserResource($user)
        ], 201);
    }

    /**
     * Foydalanuvchi ma'lumotlarini yangilash
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->updateUser(
            $id,
            $request->validated(),
            Auth::user()->organization_id
        );

        return response()->json([
            'status' => true,
            'message' => __('messages.success'),
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Foydalanuvchini o'chirish
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->userService->deleteUser($id, Auth::id(), Auth::user()->organization_id);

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