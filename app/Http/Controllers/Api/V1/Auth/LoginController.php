<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    /**
     * Foydalanuvchi tizimga kirishi (Login)
     */
    public function login(Request $request): JsonResponse
    {
        // 1. Ma'lumotlarni validatsiya qilish
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // 2. Foydalanuvchini bazadan qidirish
        $user = User::where('email', $request->email)->first();

        // 3. Parolni tekshirish
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => __('messages.login_error') // "Email yoki parol noto‘g‘ri."
            ], 401);
        }

        // 4. Avvalgi barcha tokenlarni o'chirish (Single Device Login)
        $user->tokens()->delete();

        // 5. Yangi token yaratish
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => __('messages.login_success'), // "Tizimga muvaffaqiyatli kirdingiz."
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->load('organization'),
        ], 200);
    }

    /**
     * Tizimdan chiqish (Logout)
     */
    public function logout(Request $request): JsonResponse
    {
        // Foydalanuvchining joriy tokenini o'chirish
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => __('messages.logout') // "Tizimdan muvaffaqiyatli chiqdingiz."
        ], 200);
    }
}