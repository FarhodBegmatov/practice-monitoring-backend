<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function register(RegisterRequest $request)
    {
        return DB::transaction(function () use ($request) {

            // 1. Logotipni saqlash
            $logoPath = null;
            if ($request->hasFile('org_logo')) {
                $logoPath = $request->file('org_logo')->store('logos', 'public');
            }

            // 2. Universitetni yaratish
            $organization = Organization::create([
                'name' => $request->org_name,
                'slug' => Str::slug($request->org_name) . '-' . rand(100, 999),
                'address' => $request->org_address,
                'logo' => $logoPath,
            ]);

            // 3. Admin foydalanuvchini yaratish
            $user = User::create([
                'organization_id' => $organization->id,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'admin',
            ]);

            // 4. Token yaratish
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'status' => 'success',
                'message' => 'Universitet va Admin muvaffaqiyatli ro\'yxatdan o\'tdi',
                'token' => $token,
                'user' => $user->load('organization'),
            ], 201);
        });
    }
}