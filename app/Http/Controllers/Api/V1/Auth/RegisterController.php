<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Services\AuthService;
use App\Traits\ApiExceptionHandlerTrait;
use Illuminate\Http\JsonResponse;
use Exception;

class RegisterController extends Controller
{
    use ApiExceptionHandlerTrait;

    public function __construct(
        protected AuthService $authService
    ) {
    }

    /**
     * Yangi Universitet va Adminni ro'yxatdan o'tkazish
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if ($request->hasFile('org_logo')) {
                $data['org_logo_path'] = $request->file('org_logo')->store('logos', 'public');
            }

            $result = $this->authService->register($data);

            return response()->json([
                'status' => true,
                'message' => __('messages.register_success'),
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'user' => $result['user'],
            ], 201);
        } catch (Exception $e) {
            return $this->errorResponse($e);
        }
    }
}
