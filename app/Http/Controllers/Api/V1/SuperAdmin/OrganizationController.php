<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    /**
     * Barcha tashkilotlarni ro'yxati
     */
    public function index(): JsonResponse
    {
        $organizations = Organization::withCount(['users', 'groups'])->get();
        return response()->json([
            'status' => true, 
            'data' => $organizations
        ]);
    }

    /**
     * Yangi tashkilot va unga Admin yaratish
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|min:8',
        ]);

        $organization = Organization::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . rand(1000, 9999),
            'address' => $validated['address'],
        ]);

        $user = User::create([
            'organization_id' => $organization->id,
            'name' => $validated['admin_name'],
            'email' => $validated['admin_email'],
            'password' => Hash::make($validated['admin_password']),
            'role' => User::ROLE_ADMIN,
        ]);

        return response()->json([
            'status' => true, 
            'data' => $organization->load('users')
        ], 201);
    }

    /**
     * Tashkilot ma'lumotlarini yangilash
     */
    public function update(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'address' => 'sometimes|required|string|max:255',
        ]);

        $organization->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Tashkilot muvaffaqiyatli yangilandi',
            'data' => $organization->loadCount(['users', 'groups'])
        ]);
    }

    /**
     * Tashkilotni o'chirish
     */
    public function destroy(Organization $organization): JsonResponse
    {
        $organization->delete();
        return response()->json([
            'status' => true,
            'message' => 'Tashkilot muvaffaqiyatli o\'chirildi'
        ]);
    }
}
