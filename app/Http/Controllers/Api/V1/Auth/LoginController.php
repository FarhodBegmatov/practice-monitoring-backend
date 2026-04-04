<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Services\AuthService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class LoginController extends Controller
{
    use ApiExceptionHandlerTrait;

    public function __construct(
        protected AuthService $authService
    ) {
    }

    /**
     * Foydalanuvchi tizimga kirishi (Login)
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());

            return response()->json([
                'status' => true,
                'message' => __('messages.login_success'),
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'user' => $result['user'],
            ], 200);
        } catch (Exception $e) {
            return $this->errorResponse($e, 401);
        }
    }

    /**
     * Tizimdan chiqish (Logout)
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'status' => true,
            'message' => __('messages.logout')
        ], 200);
    }
}