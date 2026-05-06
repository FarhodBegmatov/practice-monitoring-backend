<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Http\Resources\Api\V1\User\UserCollection;
use App\Services\UserService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class UserController extends Controller
{
    use ApiExceptionHandlerTrait;

    public function __construct(
        protected UserService $userService
    ) {
    }

    /**
     * Tashkilot foydalanuvchilari ro'yxati
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $supervisorId = $user->role === 'supervisor' ? $user->id : null;

        $users = $this->userService->getOrganizationUsers(
            $user->organization_id,
            $request->query('role'),
            $supervisorId,
            $request->query('department_id')
        );

        return $this->successResponse(new UserCollection($users));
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

        return $this->successResponse(new UserResource($user), __('messages.success'), 201);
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

        return $this->successResponse(new UserResource($user));
    }

    /**
     * Foydalanuvchini o'chirish
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->userService->deleteUser($id, Auth::id(), Auth::user()->organization_id);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse($e);
        }
    }
}