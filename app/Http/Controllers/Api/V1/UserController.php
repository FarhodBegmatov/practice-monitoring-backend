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

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $users = $this->userService->getOrganizationUsers(
            Auth::user()->organization_id,
            $request->query('role')
        );

        return response()->json([
            'status' => true,
            'data' => new UserCollection($users)
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            $request->validated(),
            Auth::user()->organization_id
        );

        return response()->json([
            'status' => true,
            'message' => 'Foydalanuvchi muvaffaqiyatli qo\'shildi',
            'data' => new UserResource($user)
        ], 201);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->updateUser(
            $id,
            $request->validated(),
            Auth::user()->organization_id
        );

        return response()->json([
            'status' => true,
            'message' => 'Ma\'lumotlar yangilandi',
            'data' => new UserResource($user)
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->userService->deleteUser($id, Auth::id(), Auth::user()->organization_id);
            return response()->json([
                'status' => true,
                'message' => 'Foydalanuvchi o\'chirildi'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400);
        }
    }
}