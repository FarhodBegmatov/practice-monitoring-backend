<?php

namespace App\Services;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class AuthService
{
    /**
     * Foydalanuvchi tizimga kirishi
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new Exception(__('messages.login_error'), 401);
        }

        // Single Device Login: avvalgi tokenlarni o'chirish
        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user->load(['organization', 'group']),
        ];
    }

    /**
     * Yangi Universitet va Adminni ro'yxatdan o'tkazish
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // 1. Logotipni saqlash
            $logoPath = $data['org_logo_path'] ?? null;

            // 2. Universitetni yaratish
            $organization = Organization::create([
                'name' => $data['org_name'],
                'slug' => Str::slug($data['org_name']) . '-' . rand(100, 999),
                'address' => $data['org_address'],
                'logo' => $logoPath,
            ]);

            // 3. Admin foydalanuvchini yaratish
            $user = User::create([
                'organization_id' => $organization->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'admin',
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return [
                'token' => $token,
                'user' => $user->load('organization'),
            ];
        });
    }

    /**
     * Tizimdan chiqish
     */
    public function logout($user): void
    {
        $user->currentAccessToken()->delete();
    }
}
