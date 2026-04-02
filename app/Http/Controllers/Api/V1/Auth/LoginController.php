<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Foydalanuvchi tizimga kirishi (Login)
     */
    public function login(Request $request)
    {
        // 1. Ma'lumotlarni validatsiya qilish
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // 2. Foydalanuvchini bazadan qidirish
        // Load('organization') orqali qaysi universitetga tegishliligini ham olamiz
        $user = User::where('email', $request->email)->first();

        // 3. Parolni tekshirish
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email yoki parol noto‘g‘ri.'
            ], 401);
        }

        // 4. Avvalgi barcha tokenlarni o'chirish (Xavfsizlik uchun - bitta device login)
        // Agar bir vaqtda bir nechta qurilmada ishlash kerak bo'lsa, buni olib tashlang
        $user->tokens()->delete();

        // 5. Yangi token yaratish
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Tizimga muvaffaqiyatli kirdingiz',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->load('organization'), // Foydalanuvchi va uning universiteti
        ], 200);
    }

    /**
     * Tizimdan chiqish (Logout)
     */
    public function logout(Request $request)
    {
        // Foydalanuvchining joriy tokenini o'chirish
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Tizimdan muvaffaqiyatli chiqdingiz'
        ], 200);
    }
}